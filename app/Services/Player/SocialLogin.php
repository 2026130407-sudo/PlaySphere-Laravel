<?php

namespace App\Services\Player;

use App\Enums\SocialProvider;
use App\Exceptions\ApiException;
use App\Models\Player;
use App\Models\SocialAccount;
use App\Support\Limits;
use App\Support\Login;
use App\Support\SocialIdentity;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Throwable;

/**
 * Log in with Google, Facebook or Apple. An account is only ever found by the number the provider gives a person, never by an
 * email address. Whoever wants to connect a provider with an existing account has to log in to that account first.
 */
class SocialLogin
{
    /** Session keys: the login that was started, and a confirmed person who has no account yet. */
    private const STARTED = 'social_started';

    private const PENDING = 'social_pending';

    private const MINUTES = 15;

    public function __construct(private Accounts $accounts) {}

    /** All settings are there, and the table has been made (php artisan migrate). */
    public function ready(SocialProvider $provider): bool
    {
        return $provider->ready() && Schema::hasTable('social_accounts');
    }

    /** True while a logged-in player is adding a provider, not logging in. */
    public function isConnecting(): bool
    {
        return session(self::STARTED.'.player') !== null;
    }

    /** Sends the browser to the provider. $player is set when a logged-in player connects a provider. */
    public function start(SocialProvider $provider, ?string $next, ?Player $player = null): RedirectResponse
    {
        session()->forget(self::PENDING);
        session()->put(self::STARTED, ['provider' => $provider->value, 'next' => $next, 'player' => $player?->id, 'at' => now()->getTimestamp()]);

        return $this->driver($provider)->redirect();
    }

    /**
     * Reads the provider's answer. The state in it must be the one of this browser, and each one works once.
     *
     * @return array{SocialIdentity, array{next: ?string, player: ?int}}
     */
    public function answer(SocialProvider $provider, Request $request): array
    {
        $started = session()->pull(self::STARTED);
        $state = session('state');
        $given = $request->input('state');

        if (! is_array($started) || $started['provider'] !== $provider->value || $started['at'] < now()->subMinutes(self::MINUTES)->getTimestamp()
            || ! is_string($state) || $state === '' || ! is_string($given) || ! hash_equals($state, $given)) {
            session()->forget(['state', 'code_verifier', 'nonce']);
            throw new ApiException('expired', 'This sign-in has expired or was started in another window. Please try again.');
        }

        if ($request->has('error') || ! is_string($request->input('code')) || $request->input('code') === '') {
            session()->forget(['state', 'code_verifier', 'nonce']);
            $cancelled = in_array($request->input('error'), ['access_denied', 'user_cancelled_authorize', 'user_cancelled_login'], true);
            throw new ApiException('cancelled', $cancelled
                ? "You cancelled the sign-in with {$provider->label()}. Nothing was changed."
                : "{$provider->label()} did not complete the sign-in. Please try again.");
        }

        try {
            $identity = SocialIdentity::from($provider, $this->driver($provider)->user());
        } catch (Throwable $e) {
            // the message can contain an access token, so only the kind of fault is written down
            $wrong = $this->wrongSetting($e);
            Log::warning('Sign-in with a provider failed', ['provider' => $provider->value, 'fault' => $e::class, 'status' => $e->getCode(), 'setting' => $wrong]);
            throw new ApiException('provider', match (true) {
                $e instanceof InvalidStateException => 'This sign-in could not be confirmed. Please try again.',
                $e instanceof ConnectException => "{$provider->label()} cannot be reached at the moment. Please try again later, or use your email and password.",
                $wrong !== null => "Sign-in with {$provider->label()} is not set up correctly on this website. Please use your email and password.",
                default => "{$provider->label()} could not confirm the sign-in right now. Please try again, or use your email and password.",
            });
        } finally {
            session()->forget(['state', 'code_verifier', 'nonce']);
        }

        return [$identity ?? throw new ApiException('provider', "{$provider->label()} did not say who you are. Please try again."), $started];
    }

    /** True when this person has an account and is logged in now. */
    public function enter(SocialIdentity $who): bool
    {
        $link = $this->find($who);

        if (! $link) {
            return false;
        }

        $player = $link->player;

        if (! $player->is_active) {
            throw new ApiException('inactive', 'This account is not active.');
        }

        $link->provider_email = $who->email;
        $link->updated_at = now();
        $link->save();
        $player->last_login_at = now();
        $player->save();
        $this->logIn($player);

        return true;
    }

    /** Connects a provider with the account of a player who is logged in. */
    public function connect(Player $player, SocialIdentity $who): void
    {
        try {
            DB::transaction(fn () => SocialAccount::create([
                'user_id' => $player->id, 'provider' => $who->provider, 'provider_user_id' => $who->id, 'provider_email' => $who->email,
            ]));
        } catch (UniqueConstraintViolationException) {
            $owner = $this->find($who)?->user_id;

            if ($owner !== $player->id) {
                throw new ApiException('taken', $owner
                    ? "This {$who->provider->label()} account is already connected with another PlaySphere account."
                    : "Your PlaySphere account is already connected with another {$who->provider->label()} account. Disconnect that one first.");
            }
        }
    }

    /** The last way to log in can never be removed. */
    public function disconnect(Player $player, SocialProvider $provider): void
    {
        DB::transaction(function () use ($player, $provider) {
            $password = Player::whereKey($player->id)->lockForUpdate()->value('password');

            if ($password === null && SocialAccount::where('user_id', $player->id)->count() < 2) {
                throw new ApiException('last_login', "Set a password first. Without {$provider->label()} you could not log in any more.");
            }

            SocialAccount::where('user_id', $player->id)->where('provider', $provider)->delete();
        });
    }

    /** A new player. Never an administrator: those are a separate table that this code does not touch. */
    public function register(SocialIdentity $who, string $username, string $name, string $ip): void
    {
        Limits::check('register:'.$ip, 30, 3600, 'Too many new accounts from this connection. Please try again later.');

        try {
            $player = DB::transaction(function () use ($who, $username, $name) {
                // only an address the provider has checked becomes the address of the account
                $player = $this->accounts->create(['username' => $username, 'email' => $who->emailVerified ? $who->email : null, 'password' => null]);
                DB::table('user_profiles')->where('user_id', $player->id)->update(['full_name' => $name]);
                SocialAccount::create(['user_id' => $player->id, 'provider' => $who->provider, 'provider_user_id' => $who->id, 'provider_email' => $who->email]);

                return $player;
            });
        } catch (UniqueConstraintViolationException $e) {
            // a double click: the first one made the account
            if ($this->enter($who)) {
                return;
            }

            throw str_contains($e->getMessage(), 'email_unique')
                ? new ApiException('email_taken', 'There is already a PlaySphere account with this email address.')
                : new ApiException('taken', 'This username is already taken.');
        }

        $this->logIn($player);
    }

    public function hold(SocialIdentity $who, ?string $next): void
    {
        session()->put(self::PENDING, ['who' => $who->toArray(), 'next' => $next, 'at' => now()->getTimestamp()]);
    }

    /** @return array{SocialIdentity, ?string}|null the confirmed person who still has to choose an account */
    public function pending(): ?array
    {
        $held = session(self::PENDING);

        return is_array($held) && $held['at'] >= now()->subMinutes(self::MINUTES)->getTimestamp()
            ? [SocialIdentity::fromArray($held['who']), $held['next']] : null;
    }

    public function drop(): void
    {
        session()->forget([self::PENDING, self::STARTED]);
    }

    /** An account with the same address. Only used to explain the next step, never to log in. */
    public function sameEmail(SocialIdentity $who): ?Player
    {
        return $who->email === null ? null : Player::where('email', $who->email)->first();
    }

    /** A free username. It is taken from the first name only, because other players can see it. */
    public function suggestName(SocialIdentity $who): string
    {
        $base = substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii(Str::before($who->name, ' '))), 0, 11);
        $base = strlen($base) < 3 ? 'Voyager' : $base;

        do {
            $name = $base.random_int(1000, 99999);
        } while (Player::where('username', $name)->exists());

        return $name;
    }

    /** @return array<string, ?string> provider => address there, for the settings page */
    public function connected(Player $player): array
    {
        return Schema::hasTable('social_accounts') ? SocialAccount::where('user_id', $player->id)->pluck('provider_email', 'provider')->all() : [];
    }

    private function find(SocialIdentity $who): ?SocialAccount
    {
        return SocialAccount::with('player')->where('provider', $who->provider)->where('provider_user_id', $who->id)->first();
    }

    private function logIn(Player $player): void
    {
        $this->drop();
        Login::start('player', $player);
    }

    /** The code of a fault that only the owner of the website can repair, see docs/SOCIAL_LOGIN_SETUP_GUIDE.md. Never other text of the answer. */
    private function wrongSetting(Throwable $e): ?string
    {
        $answer = $e instanceof BadResponseException ? json_decode((string) $e->getResponse()->getBody(), true) : null;
        $code = is_array($answer) ? ($answer['error'] ?? null) : null;

        return in_array($code, ['invalid_client', 'unauthorized_client', 'redirect_uri_mismatch'], true) ? $code : null;
    }

    private function driver(SocialProvider $provider): AbstractProvider
    {
        Socialite::forgetDrivers(); // a used one remembers the last person
        $driver = Socialite::driver($provider->value)->setRequest(request())->redirectUrl($provider->callbackUrl())
            ->setHttpClient(app(Client::class, ['config' => ['timeout' => 10, 'connect_timeout' => 5]]));

        return match ($provider) {
            SocialProvider::Google => $driver->enablePKCE()->with(['prompt' => 'select_account']),
            SocialProvider::Facebook => $driver->fields(['name', 'email']),
            SocialProvider::Apple => $driver,
        };
    }
}
