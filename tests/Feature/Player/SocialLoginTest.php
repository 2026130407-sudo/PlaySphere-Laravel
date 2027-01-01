<?php

namespace Tests\Feature\Player;

use App\Enums\SocialProvider;
use App\Models\Admin;
use App\Models\Player;
use App\Models\SocialAccount;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Tests\PlayerTestCase;

/**
 * Login with Google, Facebook and Apple. The providers are played by prepared answers (mocks): these tests show that PlaySphere
 * asks and reacts correctly. They do not show that a real login works; that needs the project owner's own provider settings.
 */
class SocialLoginTest extends PlayerTestCase
{
    /** @var list<array{request: RequestInterface}> what PlaySphere sent to the provider */
    private array $sent = [];

    private static ?array $keys = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);

        foreach (['google', 'facebook', 'apple'] as $name) {
            config(["services.$name.client_id" => "test-$name-id", "services.$name.client_secret" => "test-$name-secret", "services.$name.redirect" => "/auth/$name/callback"]);
        }

        config(['services.apple.redirect' => 'https://localhost/auth/apple/callback', 'services.apple.team_id' => null, 'services.apple.key_id' => null, 'services.apple.private_key' => null]);
    }

    /* ---------- the pretended providers ---------- */

    private function provider(Response|ConnectException ...$answers): void
    {
        $this->sent = [];
        $stack = HandlerStack::create(new MockHandler($answers));
        $stack->push(Middleware::history($this->sent));
        $this->app->bind(Client::class, fn () => new Client(['handler' => $stack]));
    }

    private function reply(array $data, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($data));
    }

    /** Presses the button and returns what is in the address of the provider. */
    private function press(string $name, string $next = ''): array
    {
        $response = $this->get("/auth/$name".($next ? '?next='.urlencode($next) : ''))->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query + ['address' => strtok($response->headers->get('Location'), '?')];
    }

    private function google(array $who = [], string $next = ''): TestResponse
    {
        $state = $this->press('google', $next)['state'];
        $this->provider($this->reply(['access_token' => 'token-of-google', 'expires_in' => 3600]),
            $this->reply($who + ['sub' => 'g-1', 'name' => 'Luna Moon', 'email' => 'luna.moon@example.test', 'email_verified' => true]));

        return $this->get("/auth/google/callback?code=abc&state=$state");
    }

    private function facebook(array $who = []): TestResponse
    {
        $state = $this->press('facebook')['state'];
        $this->provider($this->reply(['access_token' => 'token-of-facebook', 'expires_in' => 3600]), $this->reply($who + ['id' => 'f-1', 'name' => 'Luna Moon']));

        return $this->get("/auth/facebook/callback?code=abc&state=$state");
    }

    /** Apple signs its answer; here a key made for this test does. */
    private function apple(array $claims = [], ?array $user = null, ?string $state = null): TestResponse
    {
        $asked = $this->press('apple');
        self::$keys ??= $this->makeKeys();
        [$private, $public] = self::$keys;
        Cache::put('socialite:Apple-JWKSet', ['keys' => [$public]], 300);
        $token = JWT::encode($claims + ['iss' => 'https://appleid.apple.com', 'aud' => 'test-apple-id', 'sub' => 'a-1', 'nonce' => $asked['nonce'],
            'email' => 'x7k2@privaterelay.appleid.com', 'email_verified' => 'true', 'is_private_email' => 'true', 'iat' => time() - 1, 'exp' => time() + 600], $private, 'RS256', 'test');
        $this->provider($this->reply(['access_token' => 'token-of-apple', 'id_token' => $token, 'expires_in' => 3600]));

        return $this->fromApple(['code' => 'abc', 'state' => $state ?? $asked['state']] + ($user ? ['user' => json_encode($user)] : []));
    }

    private function fromApple(array $form): TestResponse
    {
        $relay = $this->post('/auth/apple/callback', $form)->assertStatus(303);

        return $this->get($relay->headers->get('Location'));
    }

    private function makeKeys(): array
    {
        $private = $this->newKey(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        $rsa = openssl_pkey_get_details(openssl_pkey_get_private($private))['rsa'];

        return [$private, ['kty' => 'RSA', 'kid' => 'test', 'use' => 'sig', 'alg' => 'RS256', 'n' => JWT::urlsafeB64Encode($rsa['n']), 'e' => JWT::urlsafeB64Encode($rsa['e'])]];
    }

    /** Made new for every run, so there is no key in the project. PHP on Windows needs a settings file for this. */
    private function newKey(array $kind): string
    {
        $file = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($file, "[req]\ndistinguished_name = dn\n[dn]\n");
        $options = $kind + ['config' => $file];
        openssl_pkey_export(openssl_pkey_new($options), $pem, null, $options);
        unlink($file);

        return $pem;
    }

    private function join(string $username = 'Moonlight'): TestResponse
    {
        return $this->post('/auth/finish', ['username' => $username, 'name' => 'Luna Moon']);
    }

    private function connectDirectly(Player $player, string $provider, string $id): void
    {
        SocialAccount::create(['user_id' => $player->id, 'provider' => $provider, 'provider_user_id' => $id, 'provider_email' => null]);
    }

    /* ---------- Google ---------- */

    public function test_google_is_asked_for_name_and_email_only_with_state_and_pkce(): void
    {
        $query = $this->press('google');

        $this->assertSame('https://accounts.google.com/o/oauth2/auth', $query['address']);
        $this->assertSame(['test-google-id', 'http://localhost/auth/google/callback', 'openid profile email', 'code', 'S256'],
            [$query['client_id'], $query['redirect_uri'], $query['scope'], $query['response_type'], $query['code_challenge_method']]);
        $this->assertSame(40, strlen($query['state']));
        $this->assertStringNotContainsString('secret', http_build_query($query));
    }

    public function test_a_new_google_player_chooses_a_username_and_starts_with_an_empty_account(): void
    {
        $this->google()->assertRedirect(route('social.finish'));
        $this->assertGuest('player');
        $this->assertSame(0, Player::count());

        $this->get('/auth/finish')->assertOk()->assertSee('New to PlaySphere?')->assertSee('luna.moon@example.test')->assertSee('value="Luna', false);
        $before = session()->getId();
        $this->join()->assertRedirect('/profile');

        $player = Player::sole();
        $this->assertAuthenticatedAs($player, 'player');
        $this->assertNotSame($before, session()->getId());
        $this->assertSame(['Moonlight', 'luna.moon@example.test', null, 'Luna Moon'], [$player->username, $player->email, $player->password, $player->profile->full_name]);
        $this->assertSame([0, 0, 1], [$player->progress->xp, $player->progress->points, $player->progress->level]);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $player->id, 'provider' => 'google', 'provider_user_id' => 'g-1', 'provider_email' => 'luna.moon@example.test']);
        $this->get('/profile')->assertOk()->assertSee('Set a password')->assertSee('Connected: luna.moon@example.test');
        $this->api('mood/log', ['mood' => 'Happy'])->assertOk();
        $this->assertBalanced($player);
    }

    public function test_no_access_token_is_stored_anywhere(): void
    {
        $this->google();
        $this->join();
        $this->assertSame(['id', 'user_id', 'provider', 'provider_user_id', 'provider_email', 'created_at', 'updated_at'], array_keys((array) DB::table('social_accounts')->first()));
        $this->assertStringNotContainsString('token-of-google', json_encode(session()->all()));
    }

    public function test_a_returning_google_player_gets_the_same_account_with_everything_in_it(): void
    {
        $player = $this->player();
        $this->give($player, 470, 75);
        $this->connectDirectly($player, 'google', 'g-1');
        $hash = $player->fresh()->password;

        // even with another address at Google it is the same person
        $this->google(['email' => 'new@example.test'], 'games?play=2048')->assertRedirect('/games?play=2048');

        $this->assertAuthenticatedAs($player, 'player');
        $this->assertSame([1, 1], [Player::count(), SocialAccount::count()]);
        $this->assertSame([470, 75], [$this->progress($player)->xp, $this->progress($player)->points]);
        $this->assertSame([$hash, 'tester@example.test'], [$player->fresh()->password, $player->fresh()->email]);
        $this->assertBalanced($player);
    }

    public function test_a_double_click_creates_one_account(): void
    {
        $this->google();
        $held = session('social_pending');
        $this->join();
        $this->post('/api/auth/logout');
        auth('player')->logout();
        session(['social_pending' => $held]);
        $this->join('Moonlight2')->assertRedirect('/profile');
        $this->assertSame([1, 1], [Player::count(), SocialAccount::count()]);
        $this->assertAuthenticatedAs(Player::sole(), 'player');
    }

    public function test_the_username_is_checked_and_never_another_players(): void
    {
        $this->player('Taken');
        $this->google();

        foreach (['x' => 'Use 3 to 16', 'taken' => 'already taken', 'admin' => 'reserved', '' => 'Please choose'] as $name => $message) {
            $this->from('/auth/finish')->join($name)->assertRedirect('/auth/finish');
            $this->get('/auth/finish')->assertSee($message);
        }

        $this->assertSame(1, Player::count());
        $this->assertGuest('player');
    }

    /* ---------- cancelled, false and late answers ---------- */

    #[DataProvider('cancelled')]
    public function test_a_cancelled_sign_in_changes_nothing(string $name, string $error): void
    {
        $state = $this->press($name)['state'];
        $this->provider();
        $answer = ['error' => $error, 'state' => $state];
        ($name === 'apple' ? $this->fromApple($answer) : $this->get("/auth/$name/callback?".http_build_query($answer)))->assertRedirect('/login');
        $this->get('/login')->assertSee('You cancelled the sign-in with '.ucfirst($name).'. Nothing was changed.');
        $this->assertGuest('player');
        $this->assertSame([0, 0, 0], [Player::count(), SocialAccount::count(), count($this->sent)]);
    }

    public static function cancelled(): array
    {
        return [['google', 'access_denied'], ['facebook', 'access_denied'], ['apple', 'user_cancelled_authorize']];
    }

    #[DataProvider('names')]
    public function test_an_answer_with_a_false_missing_or_used_state_is_refused(string $name): void
    {
        $this->connectDirectly($this->player(), $name, 'x-1');
        $send = fn (array $answer) => $name === 'apple' ? $this->fromApple($answer) : $this->get("/auth/$name/callback?".http_build_query($answer));

        // nobody pressed a button
        $this->provider();
        $send(['code' => 'abc', 'state' => 'anything'])->assertRedirect('/login');

        foreach (['false', '', null] as $false) {
            $state = $this->press($name)['state'];
            $this->provider();
            $send(array_filter(['code' => 'abc', 'state' => $false], fn ($v) => $v !== null))->assertRedirect('/login')->assertSessionHas('problem');
            // the right one is used up as well
            $send(['code' => 'abc', 'state' => $state])->assertRedirect('/login');
            $this->assertCount(0, $this->sent);
        }

        $this->assertGuest('player');
    }

    public static function names(): array
    {
        return [['google'], ['facebook'], ['apple']];
    }

    public function test_the_answer_of_one_provider_is_not_accepted_as_another_one(): void
    {
        $state = $this->press('google')['state'];
        $this->provider();
        $this->get("/auth/facebook/callback?code=abc&state=$state")->assertRedirect('/login');
        $this->assertCount(0, $this->sent);
    }

    public function test_an_old_sign_in_expires(): void
    {
        $state = $this->press('google')['state'];
        $this->provider();
        $this->travel(16)->minutes();
        $this->get("/auth/google/callback?code=abc&state=$state")->assertRedirect('/login');
        $this->get('/login')->assertSee('This sign-in has expired');

        $this->google();
        $this->travel(16)->minutes();
        $this->join()->assertRedirect('/login');
        $this->assertSame(0, Player::count());
    }

    public function test_a_fault_at_the_provider_is_explained_and_the_log_holds_no_token(): void
    {
        Log::spy();
        $state = $this->press('google')['state'];
        $this->provider($this->reply(['access_token' => 'token-of-google']), $this->reply(['error' => 'token-of-google'], 500));
        $this->get("/auth/google/callback?code=abc&state=$state")->assertRedirect('/login');
        $this->get('/login')->assertSee('Google could not confirm the sign-in right now');
        Log::shouldHaveReceived('warning')->once()->withArgs(fn ($text, $context) => ! str_contains($text.json_encode($context), 'token-of-google'));
        $this->assertGuest('player');
    }

    public function test_wrong_settings_and_a_missing_connection_are_explained_without_details(): void
    {
        $faults = ['is not set up correctly on this website' => $this->reply(['error' => 'invalid_client', 'error_description' => 'hidden-detail'], 401),
            'Google could not confirm the sign-in right now' => $this->reply(['error' => 'hidden-detail'], 400),
            'Google cannot be reached at the moment' => new ConnectException('hidden-detail', new Request('POST', 'https://example.test'))];

        Log::spy();

        foreach ($faults as $message => $answer) {
            $state = $this->press('google')['state'];
            $this->provider($answer);
            $this->get("/auth/google/callback?code=abc&state=$state")->assertRedirect('/login');
            $this->get('/login')->assertOk()->assertSee($message)->assertDontSee('hidden-detail')->assertSee('name="password"', false);
        }

        Log::shouldHaveReceived('warning')->times(3)->withArgs(fn ($text, $context) => ! str_contains($text.json_encode($context), 'hidden-detail'));

        $this->assertGuest('player');
    }

    public function test_the_check_command_finds_the_wrong_setting_and_never_shows_a_value(): void
    {
        $page = fn (string $fault) => Http::response('', 302, ['Location' => 'https://accounts.google.com/signin/oauth/'.($fault ? 'error?authError='.base64_encode("\n$fault") : 'identifier?x=1')]);
        $check = function (string $fault, string $error, string $expected, int $code) use ($page) {
            Http::swap(new Factory);
            Http::preventStrayRequests();
            Http::fake(['accounts.google.com/*' => $page($fault), 'oauth2.googleapis.com/*' => Http::response(['error' => $error], 400)]);
            $this->assertSame($code, Artisan::call('google:check'));
            $text = Artisan::output();
            $this->assertStringContainsString($expected, $text);
            $this->assertStringContainsString('http://localhost/auth/google/callback', $text);
            $this->assertStringNotContainsString('test-google', $text);
        };

        $check('', 'invalid_grant', 'Google accepts', 0);
        $check('redirect_uri_mismatch', '', 'does not know the callback address', 1);
        $check('invalid_client', '', 'does not know this client ID', 1);
        $check('', 'invalid_client', 'does not accept the client secret', 1);
        config(['services.google.client_secret' => null]);
        $check('', '', 'GOOGLE_CLIENT_SECRET: missing', 1);
    }

    public function test_an_answer_that_names_nobody_is_refused(): void
    {
        $this->google(['sub' => ''])->assertRedirect('/login');
        $this->assertNull(session('social_pending'));
    }

    /* ---------- settings ---------- */

    #[DataProvider('names')]
    public function test_without_settings_the_provider_is_off_and_email_still_works(string $name): void
    {
        foreach ([null, '', "your-$name-client-id"] as $value) {
            config(["services.$name.client_id" => $value]);
            $this->get("/auth/$name")->assertRedirect('/login');
            $this->get('/login')->assertOk()->assertSee('is not set up on this copy of PlaySphere yet')->assertDontSee("/auth/$name\"", false);
            // Google stays visible but switched off, the others only appear once they are set up
            foreach (['/login', '/register'] as $page) {
                $page = $this->get($page)->assertOk()->assertDontSee("/auth/$name\"", false);
                $name === 'google' ? $page->assertSee('<button class="soc google" type="button" disabled', false)->assertSee('Sign-in with Google is not set up')
                    : $page->assertDontSee('with '.ucfirst($name));
            }
        }

        $this->player();
        $this->api('auth/login', ['login' => 'Tester', 'password' => self::PASSWORD])->assertOk();
        $this->get('/profile')->assertOk()->assertSee('Not set up on this copy');
        $this->post("/auth/$name/connect")->assertSessionHas('notice');
    }

    public function test_apple_needs_https_and_a_complete_key(): void
    {
        $this->assertTrue(SocialProvider::Apple->ready());
        config(['services.apple.redirect' => 'http://localhost/auth/apple/callback']);
        $this->assertFalse(SocialProvider::Apple->ready());
        config(['services.apple.redirect' => 'https://example.test/auth/apple/callback', 'services.apple.client_secret' => '']);
        $this->assertFalse(SocialProvider::Apple->ready());
        config(['services.apple.team_id' => 'T', 'services.apple.key_id' => 'K', 'services.apple.private_key' => '/no/such/file.p8']);
        $this->assertFalse(SocialProvider::Apple->ready());
        config(['services.apple.private_key' => base_path('composer.json')]);
        $this->assertTrue(SocialProvider::Apple->ready());
    }

    public function test_the_pages_show_the_buttons_and_no_secret(): void
    {
        // the normal form comes first, the providers below it
        foreach (['/login' => ['Email address or username', 'name="password"', 'Forgot your password?', 'type="submit">Sign in<', '<span>Or</span>', 'Continue with Google', 'New here?'],
            '/register' => ['name="email"', 'name="confirm"', 'type="submit">Create account<', '<span>Or</span>', 'Sign up with Google', 'Already registered?']] as $page => $texts) {
            $response = $this->get($page.'?next=games')->assertOk()->assertSeeInOrder($texts, false)->assertDontSee('-secret');
            $this->assertSame(1, substr_count($response->getContent(), 'with Google</span>'));
            $response->assertSee('/auth/google?next=games', false);
        }

        $this->get('/admin/login')->assertOk()->assertDontSee('with Google')->assertDontSee('/auth/', false);
    }

    /* ---------- Facebook ---------- */

    public function test_facebook_is_asked_for_the_email_only(): void
    {
        $query = $this->press('facebook');
        $this->assertStringStartsWith('https://www.facebook.com/v', $query['address']);
        $this->assertSame(['http://localhost/auth/facebook/callback', 'email'], [$query['redirect_uri'], $query['scope']]);

        $this->facebook();
        parse_str($this->sent[1]['request']->getUri()->getQuery(), $asked);
        $this->assertSame('name,email', $asked['fields']);
    }

    public function test_a_facebook_player_without_an_email_can_join_come_back_and_set_a_password(): void
    {
        $this->facebook()->assertRedirect(route('social.finish'));
        $this->get('/auth/finish')->assertOk()->assertSee('did not share an email address');
        $this->join()->assertRedirect('/profile');
        $player = Player::sole();
        $this->assertSame([null, null], [$player->email, $player->password]);
        $this->get('/profile')->assertOk();
        $this->api('auth/logout')->assertOk();
        $this->assertGuest('player');

        $this->facebook()->assertRedirect('/profile');
        $this->assertAuthenticatedAs($player, 'player');
        $this->assertSame(1, Player::count());

        $this->api('auth/password', ['password' => 'short', 'confirm' => 'short'])->assertStatus(422);
        $this->api('auth/password', ['password' => 'New-river-43', 'confirm' => 'New-river-43'])->assertOk();
        $this->get('/profile')->assertSee('Change password');
        // from now on the old one is needed
        $this->api('auth/password', ['password' => 'New-river-44', 'confirm' => 'New-river-44'])->assertStatus(422)->assertJsonStructure(['fields' => ['current']]);
        $this->api('auth/logout')->assertOk();
        $this->api('auth/login', ['login' => 'Moonlight', 'password' => 'New-river-43'])->assertOk();
    }

    public function test_the_address_from_facebook_is_never_taken_as_confirmed(): void
    {
        // Facebook does not say whether it checked the address, not even when the answer claims it
        $this->facebook(['email' => 'someone@example.test', 'email_verified' => true, 'verified' => true]);
        $this->get('/auth/finish')->assertSee('does not say whether your email address is confirmed');
        $this->join();
        $this->assertNull(Player::sole()->email);
        $this->assertDatabaseHas('social_accounts', ['provider' => 'facebook', 'provider_email' => 'someone@example.test']);
        // so the real owner can still register with it
        $this->api('auth/logout')->assertOk();
        $this->api('auth/register', ['username' => 'Owner', 'email' => 'someone@example.test', 'password' => self::PASSWORD, 'confirm' => self::PASSWORD])->assertOk();
    }

    /* ---------- Apple ---------- */

    public function test_apple_answers_with_a_form_and_the_relay_neither_logs_in_nor_sets_a_cookie(): void
    {
        $query = $this->press('apple');
        $this->assertSame('https://appleid.apple.com/auth/authorize', $query['address']);
        $this->assertSame(['form_post', 'name email', 'https://localhost/auth/apple/callback'], [$query['response_mode'], $query['scope'], $query['redirect_uri']]);
        $this->assertNotEmpty($query['nonce']);

        $response = $this->post('/auth/apple/callback', ['code' => 'secret-code', 'state' => $query['state'], 'user' => '{"name":{"firstName":"Luna"}}'])->assertStatus(303);
        $this->assertSame([], $response->headers->getCookies());
        $this->assertStringStartsWith('http://localhost/auth/apple/callback?answer=', $response->headers->get('Location'));
        $this->assertStringNotContainsString('secret-code', $response->headers->get('Location'));
        $this->assertStringNotContainsString('Luna', $response->headers->get('Location'));
        $this->get('/auth/apple/callback?answer=invented')->assertRedirect('/login');
    }

    public function test_a_new_apple_player_with_a_hidden_address_and_the_name_that_comes_only_once(): void
    {
        $this->apple(user: ['name' => ['firstName' => 'Luna', 'lastName' => 'Moon'], 'email' => 'false@example.test'])->assertRedirect(route('social.finish'));
        $this->get('/auth/finish')->assertSee('x7k2@privaterelay.appleid.com')->assertSee('value="Luna Moon"', false);
        $this->join();
        $player = Player::sole();
        $this->assertSame(['x7k2@privaterelay.appleid.com', 'Luna Moon'], [$player->email, $player->profile->full_name]);
        $this->api('auth/logout')->assertOk();

        // the next time Apple sends no name; nothing gets lost
        $this->apple()->assertRedirect('/profile');
        $this->assertAuthenticatedAs($player, 'player');
        $this->assertSame([1, 'Luna Moon'], [Player::count(), $player->profile()->first()->full_name]);
    }

    public function test_an_apple_player_without_name_and_email(): void
    {
        $this->apple(['email' => null, 'email_verified' => null])->assertRedirect(route('social.finish'));
        $this->get('/auth/finish')->assertOk()->assertSee('value="Voyager', false);
        $this->join();
        $this->assertNull(Player::sole()->email);
    }

    #[DataProvider('falseTokens')]
    public function test_a_false_answer_of_apple_is_refused(array $claims): void
    {
        $this->connectDirectly($this->player(), 'apple', 'a-1');
        $this->apple($claims)->assertRedirect('/login');
        $this->assertGuest('player');
    }

    public static function falseTokens(): array
    {
        return ['for another app' => [['aud' => 'another-app']], 'from somebody else' => [['iss' => 'https://example.test']],
            'used again' => [['nonce' => 'old']], 'expired' => [['exp' => time() - 60, 'iat' => time() - 600]]];
    }

    public function test_the_secret_for_apple_is_made_from_the_private_key(): void
    {
        $pem = $this->newKey(['private_key_type' => OPENSSL_KEYTYPE_EC, 'private_key_bits' => 384, 'curve_name' => 'prime256v1']);
        config(['services.apple.client_secret' => '', 'services.apple.team_id' => 'TEAM123456', 'services.apple.key_id' => 'KEY1234567', 'services.apple.private_key' => $pem]);
        $this->apple()->assertRedirect(route('social.finish'));

        parse_str((string) $this->sent[0]['request']->getBody(), $form);
        $basic = base64_decode(substr($this->sent[0]['request']->getHeaderLine('Authorization'), 6));
        $secret = str_replace('test-apple-id:', '', $basic);
        [$head, $body] = array_map(fn ($part) => json_decode(JWT::urlsafeB64Decode($part), true), array_slice(explode('.', $secret), 0, 2));
        $this->assertSame(['ES256', 'KEY1234567', 'TEAM123456', 'test-apple-id'], [$head['alg'], $head['kid'], $body['iss'], $body['sub']]);
        $this->assertSame('authorization_code', $form['grant_type']);
    }

    /* ---------- accounts that already exist ---------- */

    public function test_the_same_confirmed_address_never_opens_an_existing_account(): void
    {
        $player = $this->player();
        $hash = $player->password;
        $this->google(['email' => 'TESTER@example.test'])->assertRedirect(route('social.finish'));
        $this->assertGuest('player');
        $this->get('/auth/finish')->assertSee('There is a PlaySphere account with this email address.')->assertSee('Log in once with your PlaySphere password')->assertDontSee('New to PlaySphere?');

        // creating another account with this address is refused, too
        $this->join()->assertRedirect(route('social.finish'))->assertSessionHasErrors('username');
        $this->post('/auth/finish/login', ['login' => 'Tester', 'password' => 'wrong-password-1'])->assertRedirect(route('social.finish'))->assertSessionHasErrors('login');
        $this->assertGuest('player');
        $this->assertSame([1, 0, $hash], [Player::count(), SocialAccount::count(), $player->fresh()->password]);
    }

    public function test_the_password_connects_the_provider_with_the_existing_account(): void
    {
        $player = $this->player();
        $this->give($player, 470, 75);
        $this->google(['email' => 'tester@example.test'], 'learn');
        $this->post('/auth/finish/login', ['login' => 'tester@example.test', 'password' => self::PASSWORD])->assertRedirect('/learn')->assertSessionHas('notice');
        $this->assertAuthenticatedAs($player, 'player');
        $this->assertDatabaseHas('social_accounts', ['user_id' => $player->id, 'provider_user_id' => 'g-1']);
        $this->assertTrue(Hash::check(self::PASSWORD, $player->fresh()->password));
        $this->assertSame(470, $this->progress($player)->xp);
        $this->assertNull(session('social_pending'));

        // both ways work from now on
        $this->api('auth/logout')->assertOk();
        $this->google()->assertRedirect('/profile');
        $this->api('auth/logout')->assertOk();
        $this->api('auth/login', ['login' => 'Tester', 'password' => self::PASSWORD])->assertOk();
    }

    public function test_an_unconfirmed_address_cannot_claim_an_account(): void
    {
        $player = $this->player();

        foreach ([fn () => $this->google(['email' => 'tester@example.test', 'email_verified' => false]), fn () => $this->facebook(['email' => 'tester@example.test'])] as $i => $come) {
            $come()->assertRedirect(route('social.finish'));
            $this->assertGuest('player');
            $this->join("Other$i")->assertRedirect('/profile');
            $this->assertNotSame($player->id, auth('player')->id());
            $this->assertNull(auth('player')->user()->email);
            $this->api('auth/logout')->assertOk();
        }

        $this->assertSame(['tester@example.test', 0], [$player->fresh()->email, SocialAccount::where('user_id', $player->id)->count()]);
    }

    public function test_guessing_the_password_on_the_connect_page_is_limited(): void
    {
        $this->player();
        $this->google(['email' => 'tester@example.test']);

        foreach (range(1, 5) as $i) {
            $this->post('/auth/finish/login', ['login' => 'Tester', 'password' => "wrong-$i"]);
        }

        $this->post('/auth/finish/login', ['login' => 'Tester', 'password' => self::PASSWORD]);
        $this->get('/auth/finish')->assertSee('Too many failed attempts');
        $this->assertGuest('player');
    }

    /* ---------- connect and disconnect in the settings ---------- */

    public function test_a_player_connects_several_providers_and_removes_one(): void
    {
        $player = $this->player();
        $this->as($player);
        $state = $this->stateOf($this->post('/auth/google/connect'));
        $this->provider($this->reply(['access_token' => 't']), $this->reply(['sub' => 'g-9', 'email' => 'other@example.test', 'email_verified' => true]));
        $this->get("/auth/google/callback?code=abc&state=$state")->assertRedirect('/profile#account')->assertSessionHas('notice', 'Google is now connected. You can use it to log in.');
        $state = $this->stateOf($this->post('/auth/facebook/connect'));
        $this->provider($this->reply(['access_token' => 't']), $this->reply(['id' => 'f-9']));
        $this->get("/auth/facebook/callback?code=abc&state=$state")->assertRedirect('/profile#account');

        $this->assertSame(['facebook', 'google'], SocialAccount::where('user_id', $player->id)->orderBy('provider')->get()->map(fn ($a) => $a->provider->value)->all());
        $this->assertSame('tester@example.test', $player->fresh()->email);
        $this->get('/profile')->assertSee('Connected: other@example.test');
        $this->post('/auth/google/disconnect')->assertRedirect('/profile#account');
        $this->assertSame(1, SocialAccount::count());
    }

    private function stateOf(TestResponse $response): string
    {
        parse_str(parse_url($response->assertRedirect()->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query['state'];
    }

    public function test_one_identity_belongs_to_one_account(): void
    {
        $this->connectDirectly($first = $this->player('First'), 'google', 'g-1');
        $second = $this->player('Second');
        $this->as($second);
        $connect = function (string $id) {
            $state = $this->stateOf($this->post('/auth/google/connect'));
            $this->provider($this->reply(['access_token' => 't']), $this->reply(['sub' => $id]));

            return $this->get("/auth/google/callback?code=abc&state=$state");
        };
        $connect('g-1')->assertSessionHas('notice', 'This Google account is already connected with another PlaySphere account.');
        $connect('g-2')->assertSessionHas('notice', 'Google is now connected. You can use it to log in.');
        $connect('g-3')->assertSessionHas('notice', 'Your PlaySphere account is already connected with another Google account. Disconnect that one first.');
        $this->assertSame([[$first->id, 'g-1'], [$second->id, 'g-2']], SocialAccount::orderBy('id')->get()->map(fn ($a) => [$a->user_id, $a->provider_user_id])->all());
        $this->assertAuthenticatedAs($second, 'player');
    }

    public function test_the_provider_is_only_connected_with_the_player_who_asked_for_it(): void
    {
        $this->as($this->player('First'));
        $state = $this->stateOf($this->post('/auth/google/connect'));
        $started = session()->only(['state', 'code_verifier', 'social_started']);
        $this->as($this->player('Second'));
        session($started);
        $this->provider($this->reply(['access_token' => 't']), $this->reply(['sub' => 'g-1']));
        $this->get("/auth/google/callback?code=abc&state=$state")->assertRedirect();
        $this->assertSame(0, SocialAccount::count());
    }

    public function test_the_last_way_to_log_in_cannot_be_removed(): void
    {
        $this->google();
        $this->join();
        $this->post('/auth/google/disconnect')->assertSessionHas('notice', 'Set a password first. Without Google you could not log in any more.');
        $this->assertSame(1, SocialAccount::count());
        $this->api('auth/password', ['password' => 'New-river-43', 'confirm' => 'New-river-43'])->assertOk();
        $this->post('/auth/google/disconnect');
        $this->assertSame(0, SocialAccount::count());
    }

    public function test_guests_cannot_connect_or_disconnect(): void
    {
        foreach (['connect', 'disconnect'] as $what) {
            $this->post("/auth/google/$what")->assertRedirect('/login');
        }
    }

    /* ---------- security ---------- */

    public function test_a_first_password_logs_out_other_devices(): void
    {
        $this->google();
        $this->join();
        Player::sole()->forceFill(['password' => 'New-river-43'])->save(); // set on another device
        $this->app['auth']->forgetGuards();
        $this->get('/profile');
        $this->assertGuest('player');
    }

    public function test_a_provider_never_gives_admin_rights(): void
    {
        $admin = Admin::factory()->create(['email' => 'luna.moon@example.test']);
        $this->google()->assertRedirect(route('social.finish'));
        $this->post('/auth/finish', ['username' => 'Moonlight', 'role' => 'super_admin', 'role_id' => 1, 'is_admin' => true, 'email' => 'attacker@example.test'])->assertRedirect('/profile');

        $this->assertGuest('admin');
        $this->assertSame(1, Admin::count());
        $this->assertSame('luna.moon@example.test', Player::sole()->email);
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->assertSame($admin->password, $admin->fresh()->password);
    }

    public function test_a_disabled_account_stays_closed(): void
    {
        $player = $this->player();
        $player->forceFill(['is_active' => false])->save();
        $this->connectDirectly($player, 'google', 'g-1');
        $this->google()->assertRedirect('/login');
        $this->assertGuest('player');
    }

    public function test_after_the_login_only_pages_of_this_site_open(): void
    {
        $this->connectDirectly($this->player(), 'google', 'g-1');

        foreach (['https://evil.test', '//evil.test', 'games/../../evil', "games\nx", 'profile#account' => 1, '\\evil.test', 'login'] as $key => $next) {
            $next = is_string($key) ? $key : $next;
            $this->google([], $next)->assertRedirect($next === 'profile#account' ? '/profile#account' : '/profile');
            $this->api('auth/logout')->assertOk();
        }
    }

    public function test_the_callback_address_never_comes_from_the_request(): void
    {
        $query = $this->get('/auth/google?moved=1&redirect_uri=https://evil.test', ['Host' => 'evil.test', 'X-Forwarded-Host' => 'evil.test'])->headers->get('Location');
        $this->assertStringContainsString(urlencode('http://localhost/auth/google/callback'), $query);
        $this->assertStringNotContainsString('evil', $query);
    }

    public function test_the_sign_in_starts_on_the_host_name_of_the_callback(): void
    {
        config(['services.facebook.redirect' => 'http://localhost:8001/auth/facebook/callback']);
        $this->get('http://127.0.0.1:8001/auth/facebook?next=games')->assertRedirect('http://localhost:8001/auth/facebook?next=games&moved=1');
        $this->as($this->player());
        $this->post('http://127.0.0.1:8001/auth/facebook/connect')->assertSessionHas('notice', 'To connect Facebook, open PlaySphere at http://localhost:8001 and log in there.');
    }

    public function test_unknown_providers_do_not_exist_and_attempts_are_limited(): void
    {
        $this->get('/auth/github')->assertNotFound();

        for ($i = 0; $i < 25; $i++) {
            $last = $this->get('/auth/google');
        }

        $last->assertStatus(429);
        // the limit of the other forms is not used up by this
        $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertRedirect();
    }

    public function test_stopping_forgets_the_person(): void
    {
        $this->google();
        $this->post('/auth/finish/cancel')->assertRedirect('/login');
        $this->join()->assertRedirect('/login');
        $this->assertSame(0, Player::count());
    }

    public function test_a_player_with_history_cannot_be_deleted(): void
    {
        $this->connectDirectly($player = $this->player(), 'google', 'g-1');
        $this->assertThrows(fn () => $player->delete(), QueryException::class);
        $this->assertSame([1, 1, 1], [Player::count(), SocialAccount::count(), DB::table('user_progress')->count()]);

        // ten tables with progress and history refuse it, each on its own
        $rules = DB::select("select table_name as name from information_schema.referential_constraints where constraint_schema = database() and referenced_table_name = 'users' and delete_rule = 'RESTRICT' order by 1");
        $this->assertSame(['activity_days', 'activity_log', 'avatar_selections', 'game_completions', 'game_plays', 'mood_entries', 'reward_transactions', 'user_achievements', 'user_game_saves', 'user_progress'], array_column($rules, 'name'));
    }
}
