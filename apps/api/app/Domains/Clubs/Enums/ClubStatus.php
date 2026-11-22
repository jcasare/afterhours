<?php

namespace App\Domains\Clubs\Enums;

enum ClubStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
}
