<?php

namespace App\Domains\Identity\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class Username implements ValidationRule
{
    private const RESERVED = [
        'admin', 'administrator', 'support', 'help', 'staff', 'moderator', 'mod', 'official',
        'security', 'safety', 'system', 'root', 'api', 'www', 'me', 'settings', 'anonymous',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(?![._])(?!.*[._]{2})[a-z0-9._]{3,30}(?<![._])$/', $value)) {
            $fail('Usernames are 3 to 30 characters: letters, numbers, dots and underscores.');

            return;
        }

        $brand = Str::slug((string) config('app.name'), '');
        if (in_array($value, [...self::RESERVED, $brand], true)) {
            $fail('That username is reserved.');
        }
    }
}
