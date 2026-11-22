<?php

namespace App\Domains\Identity\Enums;

enum CodePurpose: string
{
    case SignIn = 'sign-in';
    case CampusEmail = 'campus-email';
}
