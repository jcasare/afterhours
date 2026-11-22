<?php

namespace App\Domains\Clubs\Enums;

enum JoinPolicy: string
{
    case Open = 'open';
    case Request = 'request';
}
