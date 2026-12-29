<?php

namespace App\Support;

use App\Enums\SocialProvider;
use Laravel\Socialite\Contracts\User;

/** What PlaySphere keeps of a provider's answer. The tokens are left behind on purpose. */
final class SocialIdentity
{
    private function __construct(
        public readonly SocialProvider $provider,
        public readonly string $id,
        public readonly ?string $email,
        public readonly bool $emailVerified,
        public readonly string $name,
    ) {}

    /** Null when the answer names nobody. */
    public static function from(SocialProvider $provider, User $user): ?self
    {
        $id = (string) $user->getId();
        $email = filter_var($user->getEmail(), FILTER_VALIDATE_EMAIL);
        $email = is_string($email) && strlen($email) <= 190 ? $email : null;
        // Google and Apple say whether they checked the address; Facebook does not, so it never counts as checked
        $raw = $provider === SocialProvider::Facebook ? null : ($user->getRaw()['email_verified'] ?? null);

        return $id === '' || strlen($id) > 191 ? null
            : new self($provider, $id, $email, $email !== null && in_array($raw, [true, 'true'], true), Clean::text($user->getName() ?? '', 60));
    }

    public function toArray(): array
    {
        return ['provider' => $this->provider->value] + get_object_vars($this);
    }

    public static function fromArray(array $data): self
    {
        return new self(SocialProvider::from($data['provider']), $data['id'], $data['email'], $data['emailVerified'], $data['name']);
    }
}
