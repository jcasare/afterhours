<?php

namespace App\Domains\Messaging\Enums;

enum MessageType: string
{
    case Text = 'text';
    case Photo = 'photo';
    case Video = 'video';
    case Voice = 'voice';
}
