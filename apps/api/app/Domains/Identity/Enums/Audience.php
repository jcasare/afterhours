<?php

namespace App\Domains\Identity\Enums;

/** Who can see a profile or message the user. */
enum Audience: string
{
    case Everyone = 'everyone';
    case Campus = 'campus';
    case Followers = 'followers';
    case Nobody = 'nobody';
}
