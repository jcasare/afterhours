<?php

namespace App\Domains\Identity\Contracts;

use App\Domains\Identity\Enums\IdentityProvider;
use App\Domains\Identity\Federation\ProviderProfile;
use Illuminate\Validation\ValidationException;

interface ProviderTokenVerifier
{
    /**
     * @param  string|null  $nonce  Raw nonce the client generated; the token must carry its SHA-256.
     *
     * @throws ValidationException when the token is invalid, expired, replayed or for another app
     */
    public function verify(IdentityProvider $provider, string $idToken, ?string $nonce = null): ProviderProfile;
}
