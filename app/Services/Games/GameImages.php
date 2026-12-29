<?php

namespace App\Services\Games;

use App\Models\Game;
use App\Services\ArticleImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Covers and preview pictures of games, drawn again as WebP like the pictures of articles and stored outside the public folder. */
class GameImages
{
    public const RULES = ['bail', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=400,min_height=240,max_width=4000,max_height=4000'];

    /** The form field and the column of each kind of picture. */
    public const KINDS = ['cover' => 'cover_path', 'picture' => 'picture_path'];

    private const FOLDER = 'images';

    private const MAX_WIDTH = ['cover' => 960, 'picture' => 1280];

    public function store(UploadedFile $file, string $kind): string
    {
        $path = self::FOLDER.'/'.Str::random(32).'.webp';
        Storage::disk('games')->put($path, ArticleImages::redraw($file, $kind, self::MAX_WIDTH[$kind]));

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path && str_starts_with($path, self::FOLDER.'/')) {
            Storage::disk('games')->delete($path);
        }
    }

    public function response(Game $game, string $kind): BinaryFileResponse
    {
        $path = $game->{self::KINDS[$kind]};
        abort_unless($path && Storage::disk('games')->exists($path), 404);

        return response()->file(Storage::disk('games')->path($path), ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Address of a picture for administrators, or null. Built-in games have their cover in the public folder. */
    public static function adminUrl(Game $game, string $kind = 'cover'): ?string
    {
        return self::url($game->code, $game->{self::KINDS[$kind]}, $kind, 'admin.games.image')
            ?? ($kind === 'cover' && is_file(public_path("assets/images/games/$game->code.webp")) ? asset("assets/images/games/$game->code.webp") : null);
    }

    /** Address of an uploaded picture. It changes with the picture, so browsers may keep a copy. */
    public static function url(string $code, ?string $path, string $kind, string $route = 'games.image'): ?string
    {
        return $path ? route($route, ['game' => $code, 'kind' => $kind, 'v' => substr(basename($path), 0, 8)], false) : null;
    }
}
