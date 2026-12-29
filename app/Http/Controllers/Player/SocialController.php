<?php

namespace App\Http\Controllers\Player;

use App\Enums\SocialProvider;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Rules\PlayerUsername;
use App\Services\Player\Accounts;
use App\Services\Player\SocialLogin;
use App\Support\Clean;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\RedirectResponse as Redirect;

/** Log in with Google, Facebook or Apple: to the provider, back again, and the page for whoever is new. */
class SocialController extends Controller
{
    /** Pages that may open after the login; the same list as next() in public/js/account.js. */
    private const NEXT = '~^(home|about|community|games|learn|profile|articles(/[a-z0-9-]{1,120})?)(\?(play|game)=[a-z0-9-]{1,40})?(#[a-z-]{1,30})?$~D';

    private const SETTINGS = 'profile#account';

    public function __construct(private SocialLogin $social) {}

    public function start(Request $request, SocialProvider $provider): Redirect
    {
        if (auth('player')->check()) {
            return redirect()->route('profile');
        }

        $next = $this->next($request->query('next'));

        if (! $this->social->ready($provider)) {
            return $this->login($this->notReady($provider), $next);
        }

        // the login belongs to one host name, so it has to start on the one the provider sends people back to
        if (! $this->isHome($request, $provider) && ! $request->has('moved')) {
            return redirect()->away($this->home($provider).route('social.start', array_filter(['provider' => $provider, 'next' => $next, 'moved' => 1]), false));
        }

        return $this->social->start($provider, $next);
    }

    /** A player who is logged in adds a provider to the account. */
    public function connect(Request $request, SocialProvider $provider): Redirect
    {
        if (! $this->social->ready($provider)) {
            return $this->settings($this->notReady($provider));
        }

        if (! $this->isHome($request, $provider)) {
            return $this->settings("To connect {$provider->label()}, open PlaySphere at {$this->home($provider)} and log in there.");
        }

        return $this->social->start($provider, null, $request->user());
    }

    public function disconnect(Request $request, SocialProvider $provider): RedirectResponse
    {
        try {
            $this->social->disconnect($request->user(), $provider);
        } catch (ApiException $e) {
            return $this->settings($e->getMessage());
        }

        return $this->settings("{$provider->label()} is no longer connected with your account.");
    }

    /**
     * Apple answers with a form from its own website. The browser leaves the login cookie out of such a request, so this only
     * passes the answer on, encrypted, to the normal address below. That one has the cookie and checks everything.
     */
    public function relay(Request $request): RedirectResponse
    {
        $answer = array_filter($request->only('code', 'state', 'error', 'user'), fn ($value) => is_string($value) && strlen($value) <= 1000);

        return redirect()->route('social.callback', ['provider' => SocialProvider::Apple, 'answer' => Crypt::encryptString(json_encode($answer, JSON_INVALID_UTF8_SUBSTITUTE))], 303);
    }

    public function callback(Request $request, SocialProvider $provider): RedirectResponse
    {
        if ($provider === SocialProvider::Apple && is_string($request->query('answer'))) {
            try {
                $request->merge(json_decode(Crypt::decryptString($request->query('answer')), true) ?: []);
            } catch (DecryptException) {
                // without a valid answer there is no state, which is refused below
            }
        }

        $connecting = $this->social->isConnecting();

        try {
            if (! $this->social->ready($provider)) {
                throw new ApiException('not_ready', $this->notReady($provider));
            }

            [$who, $started] = $this->social->answer($provider, $request);

            if ($started['player'] !== null) {
                $player = $request->user();

                if ($player?->id !== $started['player']) {
                    throw new ApiException('login_required', 'Your login changed in the meantime. Please log in and try again.');
                }

                $this->social->connect($player, $who);

                return $this->settings("{$provider->label()} is now connected. You can use it to log in.");
            }

            if ($this->social->enter($who)) {
                return $this->inside($started['next']);
            }
        } catch (ApiException $e) {
            return $connecting && auth('player')->check() ? $this->settings($e->getMessage()) : $this->login($e->getMessage());
        }

        $this->social->hold($who, $started['next']);

        return redirect()->route('social.finish');
    }

    /** Somebody new: choose a username, or connect with an account that already exists. */
    public function finish(): View|RedirectResponse
    {
        if (! $held = $this->social->pending()) {
            return $this->login('Please choose how you would like to sign in.');
        }

        [$who] = $held;
        $same = $this->social->sameEmail($who) !== null;

        return view('player.social-finish', [
            'who' => $who, 'sameEmail' => $same, 'canCreate' => ! ($same && $who->emailVerified),
            'suggestion' => old('username') ?? $this->social->suggestName($who),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        if (! $held = $this->social->pending()) {
            return $this->login('That took too long. Please sign in again.');
        }

        $data = $request->validate([
            'username' => ['bail', 'required', 'string', new PlayerUsername], 'name' => ['nullable', 'string', 'max:60'],
        ], ['username.required' => 'Please choose a username.', 'name.*' => 'Use at most 60 characters.']);

        try {
            $this->social->register($held[0], $data['username'], Clean::text($data['name'] ?? '', 60), $request->ip());
        } catch (ApiException $e) {
            return redirect()->route('social.finish')->withInput($request->only('username', 'name'))->withErrors(['username' => $e->getMessage()]);
        }

        return $this->inside($held[1]);
    }

    /** The password proves that the existing account is theirs; only then is the provider connected. */
    public function link(Request $request, Accounts $accounts): RedirectResponse
    {
        if (! $held = $this->social->pending()) {
            return $this->login('That took too long. Please sign in again.');
        }

        try {
            $accounts->login($request->input('login'), $request->input('password'), $request->ip());
        } catch (ApiException $e) {
            return redirect()->route('social.finish')->withInput(['login' => is_string($request->input('login')) ? $request->input('login') : ''])->withErrors(['login' => $e->getMessage()]);
        }

        $this->social->drop();

        try {
            $this->social->connect(auth('player')->user(), $held[0]);
        } catch (ApiException $e) {
            return $this->settings($e->getMessage())->with('entered', true);
        }

        return $this->inside($held[1])->with('notice', "{$held[0]->provider->label()} is now connected. You can use it to log in.");
    }

    public function cancel(): RedirectResponse
    {
        $this->social->drop();

        return $this->login('The sign-in was stopped. No account was created.');
    }

    /** "entered" lets the other open tabs of PlaySphere load again, as after a login with a password. */
    private function inside(?string $next): RedirectResponse
    {
        return redirect()->to(url(preg_replace('/^home/', '', $next ?? 'profile')))->with('entered', true);
    }

    private function login(string $problem, ?string $next = null): RedirectResponse
    {
        return redirect()->route('login', array_filter(['next' => $next]))->with('problem', $problem);
    }

    private function settings(string $notice): RedirectResponse
    {
        return redirect()->to(url(self::SETTINGS))->with('notice', $notice);
    }

    private function notReady(SocialProvider $provider): string
    {
        return "Sign-in with {$provider->label()} is not set up on this copy of PlaySphere yet. Please use your email and password.";
    }

    private function next(mixed $next): ?string
    {
        return is_string($next) && preg_match(self::NEXT, $next) ? $next : null;
    }

    /** Scheme, host and port of the callback address in the settings. */
    private function home(SocialProvider $provider): string
    {
        return preg_replace('~^(https?://[^/]+).*$~i', '$1', $provider->callbackUrl());
    }

    private function isHome(Request $request, SocialProvider $provider): bool
    {
        return strcasecmp($request->getHttpHost(), parse_url($this->home($provider), PHP_URL_HOST).(($port = parse_url($this->home($provider), PHP_URL_PORT)) ? ":$port" : '')) === 0;
    }
}
