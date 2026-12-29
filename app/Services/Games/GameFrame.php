<?php

namespace App\Services\Games;

use App\Enums\GameSource;
use App\Enums\GameStatus;
use App\Enums\VersionStatus;
use App\Models\Game;
use App\Models\GameVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the files of uploaded games to the browser. This code is not trusted, so
 *  - the answer itself puts the page into a sandbox (Content-Security-Policy: sandbox), also when somebody opens the address
 *    directly: the game has no origin and cannot reach PlaySphere's cookies, storage, pages or API;
 *  - it may only load files of its own version, nothing from the internet and nothing else from PlaySphere;
 *  - the address contains a signed pass that ends, and that stops working when the game is unpublished.
 */
class GameFrame
{
    /** What the frame of an uploaded game may do. Never add allow-same-origin here. */
    public const SANDBOX = 'allow-scripts';

    /** External games run on their own website, so keeping their own origin does not give them access to PlaySphere. */
    public const SANDBOX_EXTERNAL = 'allow-scripts allow-same-origin';

    private const PLAY = 'p';

    private const PREVIEW = 'v';

    private const BUILTIN = 'b';

    public function __construct(private PackageStore $store) {}

    /** Address of the published version of a game, or null when it cannot be played. */
    public function playUrl(Game $game): ?string
    {
        $version = $game->activeVersion;

        return $version && $this->store->isComplete($version) ? $this->url(self::PLAY, (string) $version->id, config('games.play_minutes')) : null;
    }

    public function previewUrl(Game $game, ?GameVersion $version): ?string
    {
        return match ($game->source) {
            GameSource::External => $game->external_url,
            GameSource::Upload => $version ? $this->url(self::PREVIEW, (string) $version->id, config('games.preview_minutes')) : null,
            GameSource::Builtin => $this->url(self::BUILTIN, $game->code, config('games.preview_minutes')),
        };
    }

    public function respond(Request $request, string $pass, string $path): Response
    {
        [$kind, $id, $until, $signature] = array_pad(explode('.', $pass), 4, '');
        abort_unless(hash_equals($this->sign("$kind.$id.$until"), $signature) && ctype_digit($until) && (int) $until > time(), 404);
        $base = $request->getSchemeAndHttpHost().$request->getBaseUrl().'/game-files/'.$pass.'/';

        if ($kind === self::BUILTIN) {
            return $this->builtin($request, $id, $path);
        }

        $version = GameVersion::with('parent')->find((int) $id);
        $game = $version?->parent;
        abort_unless($version && $version->status === VersionStatus::Ready && ! $game->trashed(), 404);
        abort_unless($kind === self::PREVIEW || ($game->status === GameStatus::Published && $game->active_version_id === $version->id), 404);
        $file = $this->store->file($version, $path);
        abort_unless($file, 404);
        $type = PackagePath::contentType($path);

        $response = str_starts_with($type, 'text/html')
            ? response($this->withHelper(File::get($file)))
            : new BinaryFileResponse($file, autoLastModified: false);

        return $this->close($response, $type, $this->policy($base));
    }

    /** Only files of this version: every address starts with the pass. */
    private function policy(string $base): string
    {
        return implode('; ', [
            "default-src 'none'", "script-src $base 'unsafe-inline' 'wasm-unsafe-eval' blob:", "style-src $base 'unsafe-inline'", "img-src $base data: blob:",
            "media-src $base data: blob:", "font-src $base data:", "connect-src $base data: blob:", "worker-src $base blob:", "manifest-src $base",
            "frame-src 'none'", "object-src 'none'", "base-uri $base", "form-action 'none'", "frame-ancestors 'self'", 'sandbox '.self::SANDBOX,
        ]);
    }

    /**
     * Preview of a built-in game. These games are part of PlaySphere and trusted, but here they run in the same sandbox, so
     * trying one can never change saved games or progress of a player who uses this browser.
     */
    private function builtin(Request $request, string $code, string $path): Response
    {
        $file = public_path("arcade/$code.html");
        abort_unless($path === 'index.html' && preg_match('/^[a-z0-9-]{1,40}$/D', $code) && is_file($file), 404);
        $host = $request->getSchemeAndHttpHost();
        $folder = $host.$request->getBaseUrl().'/arcade/';

        return $this->close(response($this->withHelper(File::get($file), '<base href="'.e($folder).'">')), 'text/html; charset=utf-8',
            "default-src $host https: wss: data: blob: 'unsafe-inline' 'unsafe-eval'; object-src 'none'; form-action 'none'; base-uri $host; frame-ancestors 'self'; sandbox ".self::SANDBOX);
    }

    private function close(Response $response, string $type, string $policy): Response
    {
        $response->headers->set('Content-Type', $type);
        $response->headers->set('Content-Security-Policy', $policy);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), clipboard-read=(), clipboard-write=(), payment=(), usb=(), serial=(), bluetooth=(), display-capture=(), fullscreen=()');
        $response->headers->set('Cache-Control', 'no-store, private');
        // a page without an origin needs this for its own scripts, fonts and data; no login is ever sent with these requests
        $response->headers->set('Access-Control-Allow-Origin', '*');

        return $response;
    }

    /**
     * A page in the sandbox has no browser storage, and many games stop when they ask for it. This gives them an empty one that
     * lasts until the game is closed. It also tells the page around it whether the game started. It opens nothing.
     */
    private function withHelper(string $html, string $extra = ''): string
    {
        $helper = $extra.'<script>'.File::get(resource_path('js/game-frame.js')).'</script>';

        foreach (['/<head\b[^>]*>/i', '/<html\b[^>]*>/i', '/<!doctype[^>]*>/i'] as $place) {
            if (preg_match($place, $html, $found, PREG_OFFSET_CAPTURE)) {
                return substr_replace($html, $helper, $found[0][1] + strlen($found[0][0]), 0);
            }
        }

        return $helper.$html;
    }

    private function url(string $kind, string $id, int $minutes): string
    {
        $pass = $kind.'.'.$id.'.'.(time() + $minutes * 60);

        return route('games.files', ['pass' => $pass.'.'.$this->sign($pass), 'path' => 'index.html'], false);
    }

    private function sign(string $text): string
    {
        return substr(hash_hmac('sha256', 'game-files|'.$text, (string) config('app.key')), 0, 40);
    }
}
