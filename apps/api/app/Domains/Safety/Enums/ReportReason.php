<?php

namespace App\Domains\Safety\Enums;

enum ReportReason: string
{
    case Spam = 'spam';
    case Harassment = 'harassment';
    case Hate = 'hate';
    case SexualContent = 'sexual_content';
    case Violence = 'violence';
    case SelfHarm = 'self_harm';
    case Impersonation = 'impersonation';
    case Misinformation = 'misinformation';
    case Other = 'other';
}
