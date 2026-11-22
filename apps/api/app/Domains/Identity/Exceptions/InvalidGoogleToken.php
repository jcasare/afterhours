<?php

namespace App\Domains\Identity\Exceptions;

use Illuminate\Validation\ValidationException;

final class InvalidGoogleToken
{
    public static function make(): ValidationException
    {
        return ValidationException::withMessages(['id_token' => 'Google sign-in could not be verified.']);
    }
}
