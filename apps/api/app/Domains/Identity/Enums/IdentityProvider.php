<?php

namespace App\Domains\Identity\Enums;

enum IdentityProvider: string
{
    case Google = 'google';
    case Apple = 'apple';
}
