<?php

namespace App\Domains\Identity\Contracts;

use App\Domains\Identity\Google\GoogleProfile;
use Illuminate\Validation\ValidationException;

interface GoogleTokenVerifier
{
    /** @throws ValidationException when the token is invalid, expired or for another app */
    public function verify(string $idToken): GoogleProfile;
}
