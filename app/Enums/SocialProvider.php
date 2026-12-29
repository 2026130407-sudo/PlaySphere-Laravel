<?php

namespace App\Enums;

/** Services a player can log in with. The admin side does not use them. */
enum SocialProvider: string
{
    case Google = 'google';
    case Facebook = 'facebook';
    case Apple = 'apple';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** The address that must be entered at the provider, exactly like this. Comes only from the settings, never from the request. */
    public function callbackUrl(): string
    {
        $url = (string) config("services.$this->value.redirect");

        return str_starts_with($url, '/') ? rtrim((string) config('app.url'), '/').$url : $url;
    }

    /** True when all settings are there. Without them the button is switched off. */
    public function ready(): bool
    {
        $config = config("services.$this->value", []);
        $has = fn (string $key) => is_string($config[$key] ?? null) && $config[$key] !== '' && ! str_starts_with(strtolower($config[$key]), 'your-');

        if ($this !== self::Apple) {
            return $has('client_id') && $has('client_secret');
        }

        // Apple only answers to websites with https, and takes a secret made from a private key
        $key = $has('team_id') && $has('key_id') && $has('private_key') && (is_file($config['private_key']) || str_contains($config['private_key'], 'PRIVATE KEY'));

        return $has('client_id') && ($key || $has('client_secret')) && str_starts_with($this->callbackUrl(), 'https://');
    }
}
