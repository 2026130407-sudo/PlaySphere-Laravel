<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\Player;
use App\Support\Clock;
use App\Support\Limits;
use App\Support\Login;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Player accounts: register, log in and change the password. */
class Accounts
{
    private const LOGIN_WINDOW = 900;

    public function __construct(private Catalogue $catalogue) {}

    /** @param array{username: string, email: string, password: string} $data already checked by RegisterRequest */
    public function register(array $data, string $ip): Player
    {
        Limits::check('register:'.$ip, 30, 3600, 'Too many new accounts from this connection. Please try again later.');

        try {
            return DB::transaction(fn () => $this->create($data));
        } catch (UniqueConstraintViolationException $e) {
            $field = str_contains($e->getMessage(), 'email_unique')
                ? ['email' => 'An account with this email address already exists. Try logging in.']
                : ['username' => 'This username is already taken.'];
            throw new ApiException('taken', 'Please check the marked fields.', 409, ['fields' => $field]);
        }
    }

    /** @param array{username: string, email: ?string, password: ?string} $data no password: logs in only with a provider, see SocialLogin
     *
     * A new account starts with an empty profile, no progress and the default hero. */
    public function create(array $data): Player
    {
        $player = new Player($data);
        $player->public_id = bin2hex(random_bytes(8));
        $player->last_login_at = now();
        $player->save();

        $hero = $this->catalogue->hero(config('playsphere.avatar.default'));
        $now = Clock::stamp();
        DB::table('user_profiles')->insert(['user_id' => $player->id, 'preferences' => '{}', 'updated_at' => $now]);
        DB::table('user_progress')->insert(['user_id' => $player->id, 'updated_at' => $now]);
        DB::table('avatar_selections')->insert(['user_id' => $player->id, 'hero' => $hero->code, 'realm' => $hero->default_realm, 'is_active' => true, 'updated_at' => $now]);

        return $player->refresh();
    }

    /** $who is a username or an e-mail address. Every failure gives the same answer. */
    public function login(mixed $who, mixed $password, string $ip): void
    {
        $who = is_string($who) ? mb_strtolower(mb_substr(trim($who), 0, 190)) : '';
        $password = is_string($password) ? $password : '';

        if ($who === '' || $password === '') {
            throw new ApiException('invalid', 'Enter your username or email, and your password.');
        }

        // from here, for this name from here, and for this name from everywhere
        $limits = ["login:$who:$ip" => 5, "login-ip:$ip" => 40, "login-name:$who" => 50];

        foreach ($limits as $name => $max) {
            if (RateLimiter::tooManyAttempts($name, $max)) {
                throw new ApiException('rate_limited', 'Too many failed attempts. Please wait 15 minutes and try again.', 429);
            }
        }

        $player = Player::where(str_contains($who, '@') ? 'email' : 'username', $who)->first();
        $correct = password_verify(strlen($password) > 72 ? '' : $password, $player->password ?? Login::NOBODY);

        if (! $player || ! $correct || ! $player->is_active) {
            foreach ($limits as $name => $max) {
                RateLimiter::hit($name, self::LOGIN_WINDOW);
            }

            throw new ApiException('bad_login', 'The username, email or password is not correct.', 401);
        }

        if (Hash::needsRehash($player->password)) {
            $player->password = $password;
        }

        $player->last_login_at = now();
        $player->save();
        Login::start('player', $player);
    }

    /** Other devices are logged out, see App\Http\Middleware\EndOldLogins. */
    public function changePassword(Player $player, string $password): void
    {
        $player->password = $password;
        $player->save();
        Login::renew('player');
    }
}
