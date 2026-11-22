<?php

namespace App\Domains\Identity\Enums;

enum CodePurpose: string
{
    case SignIn = 'sign-in';
    case CampusEmail = 'campus-email';
    case AddContact = 'add-contact';
    case TwoStep = 'two-step';
    case DisableTwoStep = 'disable-two-step';
}
