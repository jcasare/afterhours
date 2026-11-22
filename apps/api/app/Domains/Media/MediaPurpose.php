<?php

namespace App\Domains\Media;

enum MediaPurpose: string
{
    case Post = 'post';
    case Avatar = 'avatar';
    case Message = 'message';
    case Comment = 'comment';
    case ClubLogo = 'club_logo';
    case ClubCover = 'club_cover';
}
