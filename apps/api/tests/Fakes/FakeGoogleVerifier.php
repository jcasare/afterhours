<?php

namespace Tests\Fakes;

use App\Domains\Identity\Contracts\GoogleTokenVerifier;
use App\Domains\Identity\Exceptions\InvalidGoogleToken;
use App\Domains\Identity\Google\GoogleProfile;

final class FakeGoogleVerifier implements GoogleTokenVerifier
{
    /** @param  array<string, GoogleProfile>  $tokens */
    public function __construct(private array $tokens = []) {}

    public function verify(string $idToken): GoogleProfile
    {
        return $this->tokens[$idToken] ?? throw InvalidGoogleToken::make();
    }
}
