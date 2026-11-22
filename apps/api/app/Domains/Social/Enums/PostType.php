<?php

namespace App\Domains\Social\Enums;

enum PostType: string
{
    case Text = 'text';
    case Media = 'media';
    case Question = 'question';
}
