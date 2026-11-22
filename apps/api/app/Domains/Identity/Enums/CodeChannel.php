<?php

namespace App\Domains\Identity\Enums;

enum CodeChannel: string
{
    case Email = 'email';
    case Phone = 'phone';
    /** Sign in by handle. The code goes to the account's phone, or email if it has no phone. */
    case Username = 'username';
}
