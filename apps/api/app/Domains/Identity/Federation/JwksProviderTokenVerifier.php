<?php

namespace App\Domains\Identity\Federation;

use App\Domains\Identity\Contracts\ProviderTokenVerifier;
use App\Domains\Identity\Enums\IdentityProvider;
use App\Domains\Identity\Exceptions\InvalidProviderToken;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Verifies OpenID Connect ID tokens from Google and Apple against their published signing keys. */
final class JwksProviderTokenVerifier implements ProviderTokenVerifier
{
    private const PROVIDERS = [
        'google' => [
            'jwks' => 'https://www.googleapis.com/oauth2/v3/certs',
            'issuers' => ['accounts.google.com', 'https://accounts.google.com'],
        ],
        'apple' => [
            'jwks' => 'https://appleid.apple.com/auth/keys',
            'issuers' => ['https://appleid.apple.com'],
        ],
    ];

    /** @param  array<string, list<string>>  $clientIds  Allowed audiences per provider */
    public function __construct(private readonly array $clientIds) {}

    public function verify(IdentityProvider $provider, string $idToken, ?string $nonce = null): ProviderProfile
    {
        $config = self::PROVIDERS[$provider->value];

        try {
            $claims = JWT::decode($idToken, JWK::parseKeySet($this->keys($provider, $config['jwks'])));
        } catch (Throwable) {
            throw InvalidProviderToken::make($provider);
        }

        $audienceOk = in_array($claims->aud ?? null, $this->clientIds[$provider->value] ?? [], true);
        $issuerOk = in_array($claims->iss ?? null, $config['issuers'], true);
        $nonceOk = $nonce === null || hash_equals(hash('sha256', $nonce), (string) ($claims->nonce ?? ''));

        if (! $audienceOk || ! $issuerOk || ! $nonceOk || empty($claims->sub)) {
            throw InvalidProviderToken::make($provider);
        }

        return new ProviderProfile(
            subject: $claims->sub,
            email: isset($claims->email) ? strtolower($claims->email) : null,
            // Apple sends "true" as a string. Its private relay addresses are verified too.
            emailVerified: filter_var($claims->email_verified ?? false, FILTER_VALIDATE_BOOL),
            name: $claims->name ?? null,
        );
    }

    /** @return array<string, mixed> */
    private function keys(IdentityProvider $provider, string $url): array
    {
        // Both providers rotate keys rarely and advertise long max-age; an hour is well inside it.
        return Cache::remember("jwks:{$provider->value}", 3600, fn () => Http::timeout(5)->get($url)->throw()->json());
    }
}
