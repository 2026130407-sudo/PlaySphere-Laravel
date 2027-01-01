<?php

namespace App\Console\Commands;

use App\Enums\SocialProvider;
use App\Services\Player\SocialLogin;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Tells the owner of the website whether the Google settings in .env are complete and whether Google accepts them. Shows and changes nothing secret. */
class CheckGoogle extends Command
{
    protected $signature = 'google:check';

    protected $description = 'Check the settings for the login with Google';

    public function handle(SocialLogin $social): int
    {
        $google = SocialProvider::Google;
        $callback = $google->callbackUrl();
        $origin = preg_replace('~^(https?://[^/]+).*$~i', '$1', $callback);

        $this->line("Enter at Google, under Authorized redirect URIs:      $callback");
        $this->line("Enter at Google, under Authorized JavaScript origins: $origin");
        $this->newLine();

        foreach (['client_id' => 'GOOGLE_CLIENT_ID', 'client_secret' => 'GOOGLE_CLIENT_SECRET'] as $key => $name) {
            $this->line("$name: ".(config("services.google.$key") ? 'filled in' : 'missing in .env'));
        }

        if (! $google->ready()) {
            return $this->problem('Not ready. Fill in both values in .env, see docs/SOCIAL_LOGIN_SETUP_GUIDE.md.');
        }

        if (! $social->ready($google)) {
            return $this->problem('The table social_accounts is missing. Make a backup, then run "php artisan migrate".');
        }

        try {
            return $this->askGoogle($callback);
        } catch (ConnectionException) {
            return $this->problem('Google cannot be reached. Check the internet connection and try again.');
        }
    }

    private function askGoogle(string $callback): int
    {
        $id = config('services.google.client_id');

        // the login page: knows the client ID and the callback address. A fault leads to a page that names it
        $page = Http::withoutRedirecting()->timeout(10)->get('https://accounts.google.com/o/oauth2/auth', [
            'client_id' => $id, 'redirect_uri' => $callback, 'response_type' => 'code', 'scope' => 'openid profile email', 'state' => 'check',
        ])->header('Location');
        parse_str((string) parse_url($page, PHP_URL_QUERY), $query);
        $fault = is_string($query['authError'] ?? null) ? (string) base64_decode(strtr($query['authError'], '-_', '+/')) : '';

        if (str_contains($fault, 'redirect_uri_mismatch')) {
            return $this->problem('Google does not know the callback address. Enter it exactly as shown above. A change can take some minutes.');
        }

        if (str_contains($fault, 'invalid_client')) {
            return $this->problem('Google does not know this client ID. Copy it again.');
        }

        if ($fault !== '') {
            return $this->problem('Google refuses the login page. Open the login in the browser to read the reason.');
        }

        // an invented code: with the right secret Google only complains about the code
        $error = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'client_id' => $id, 'client_secret' => config('services.google.client_secret'), 'redirect_uri' => $callback, 'grant_type' => 'authorization_code', 'code' => 'check',
        ])->json('error');

        if ($error !== 'invalid_grant') {
            return $this->problem($error === 'invalid_client' ? 'Google does not accept the client secret. Copy it again.' : 'Google gave an unexpected answer. Try again later.');
        }

        $this->info('Google accepts the client ID, the callback address and the secret. Now log in once in the browser to be sure.');

        return self::SUCCESS;
    }

    private function problem(string $text): int
    {
        $this->newLine();
        $this->error($text);

        return self::FAILURE;
    }
}
