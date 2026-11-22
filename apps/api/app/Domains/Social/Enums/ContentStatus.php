<?php

namespace App\Domains\Social\Enums;

enum ContentStatus: string
{
    case Published = 'published';
    case Removed = 'removed';
}
