<?php

namespace App\Domains\Identity\Support;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

final class PhoneNumber
{
    /** E.164 form of a valid number, or null. Local numbers are read in the default region. */
    public static function normalize(string $input, ?string $region = null): ?string
    {
        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($input, $region ?? config('auth.phone_region'));
        } catch (NumberParseException) {
            return null;
        }

        return $util->isValidNumber($number) ? $util->format($number, PhoneNumberFormat::E164) : null;
    }
}
