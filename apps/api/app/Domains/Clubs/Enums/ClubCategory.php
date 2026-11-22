<?php

namespace App\Domains\Clubs\Enums;

enum ClubCategory: string
{
    case Academic = 'academic';
    case Tech = 'tech';
    case Arts = 'arts';
    case Music = 'music';
    case Sports = 'sports';
    case Faith = 'faith';
    case Culture = 'culture';
    case Career = 'career';
    case Volunteering = 'volunteering';
    case Gaming = 'gaming';
    case Media = 'media';
    case Hall = 'hall';
    case Other = 'other';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
