<?php

namespace App\Domains\Social\Enums;

enum ReactionType: string
{
    case Fire = 'fire';
    case Heart = 'heart';
    case Laugh = 'laugh';
    case Wow = 'wow';
    case Sad = 'sad';
}
