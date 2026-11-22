<?php

namespace App\Domains\Identity\Exceptions;

use App\Domains\Identity\Enums\IdentityProvider;
use Illuminate\Validation\ValidationException;

final class InvalidProviderToken
{
    public static function make(IdentityProvider $provider): ValidationException
    {
        return ValidationException::withMessages([
            'id_token' => ucfirst($provider->value).' sign-in could not be verified.',
        ]);
    }
}
