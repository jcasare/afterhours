<?php

namespace Tests\Fakes;

use App\Domains\Identity\Contracts\ProviderTokenVerifier;
use App\Domains\Identity\Enums\IdentityProvider;
use App\Domains\Identity\Exceptions\InvalidProviderToken;
use App\Domains\Identity\Federation\ProviderProfile;

final class FakeProviderVerifier implements ProviderTokenVerifier
{
    /** @param  array<string, ProviderProfile>  $tokens  keyed "provider:token" */
    public function __construct(private array $tokens = []) {}

    public function verify(IdentityProvider $provider, string $idToken, ?string $nonce = null): ProviderProfile
    {
        return $this->tokens["{$provider->value}:{$idToken}"] ?? throw InvalidProviderToken::make($provider);
    }
}
