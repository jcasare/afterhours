<?php

namespace App\Domains\Social\Models;

use Illuminate\Database\Eloquent\Model;

/** Raw feed signals for ranking. Append-only. */
class InteractionEvent extends Model
{
    public const UPDATED_AT = null;

    public const EVENTS = ['impression', 'open', 'dwell', 'share', 'profile_visit', 'media_open'];

    protected $fillable = ['user_id', 'subject_type', 'subject_id', 'event', 'surface', 'position', 'dwell_ms', 'session_id'];
}
