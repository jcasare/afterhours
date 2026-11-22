<?php

namespace App\Domains\Messaging\Enums;

enum ParticipantState: string
{
    case Active = 'active';
    /** A message request the recipient has not accepted yet. */
    case Requested = 'requested';
    case Left = 'left';
}
