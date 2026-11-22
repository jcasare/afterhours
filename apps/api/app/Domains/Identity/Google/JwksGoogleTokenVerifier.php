<?php

namespace App\Domains\Identity\Google;

use App\Domains\Identity\Contracts\GoogleTokenVerifier;
use App\Domains\Identity\Exceptions\InvalidGoogleToken;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Verifies Google ID tokens against Google's published signing keys. */
final class JwksGoogleTokenVerifier implements GoogleTokenVerifier
{
    private const JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';

    private const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    /** @param  list<string>  $clientIds  Web, Android and iOS OAuth client IDs */
    public function __construct(private readonly array $clientIds) {}

    public function verify(string $idToken): GoogleProfile
    {
        try {
            $claims = JWT::decode($idToken, JWK::parseKeySet($this->keys()));
        } catch (Throwable) {
            throw InvalidGoogleToken::make();
        }

        if (! in_array($claims->iss ?? null, self::ISSUERS, true)
            || ! in_array($claims->aud ?? null, $this->clientIds, true)
            || empty($claims->sub)) {
            throw InvalidGoogleToken::make();
        }

        return new GoogleProfile(
            subject: $claims->sub,
            email: isset($claims->email) ? strtolower($claims->email) : null,
            emailVerified: (bool) ($claims->email_verified ?? false),
            name: $claims->name ?? null,
        );
    }

    /** @return array<string, mixed> */
    private function keys(): array
    {
        // Google rotates keys roughly daily and advertises max-age; an hour is well inside it.
        return Cache::remember('google:jwks', 3600, fn () => Http::timeout(5)->get(self::JWKS_URL)->throw()->json());
    }
}
