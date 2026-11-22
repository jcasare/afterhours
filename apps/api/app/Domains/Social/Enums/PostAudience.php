<?php

namespace App\Domains\Social\Enums;

enum PostAudience: string
{
    case Public = 'public';
    case Campus = 'campus';
    case Followers = 'followers';
}
