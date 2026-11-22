<?php

namespace App\Domains\Messaging\Enums;

enum ConversationType: string
{
    case Direct = 'direct';
    case Group = 'group';
}
