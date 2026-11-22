<?php

namespace App\Domains\Social\Enums;

enum FeedTab: string
{
    /** Campus feed until ranking v1 (Phase 2) personalises it. */
    case ForYou = 'for_you';
    case Following = 'following';
    case Campus = 'campus';
}
