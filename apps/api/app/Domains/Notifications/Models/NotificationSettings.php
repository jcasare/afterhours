<?php

namespace App\Domains\Notifications\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSettings extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['push_reactions', 'push_comments', 'push_replies', 'push_follows', 'push_mentions', 'push_clubs', 'push_messages', 'quiet_hours', 'quiet_start', 'quiet_end'];

    protected $attributes = [
        'push_reactions' => true,
        'push_comments' => true,
        'push_replies' => true,
        'push_follows' => true,
        'push_messages' => true,
        'push_mentions' => true,
        'push_clubs' => true,
        'quiet_hours' => true,
        'quiet_start' => 22,
        'quiet_end' => 7,
    ];

    protected function casts(): array
    {
        return [
            'push_reactions' => 'boolean',
            'push_comments' => 'boolean',
            'push_replies' => 'boolean',
            'push_follows' => 'boolean',
            'push_messages' => 'boolean',
            'push_mentions' => 'boolean',
            'push_clubs' => 'boolean',
            'quiet_hours' => 'boolean',
            'quiet_start' => 'integer',
            'quiet_end' => 'integer',
        ];
    }

    /** Quiet hours may wrap midnight (22 to 7). Times are campus local. */
    public function isQuietAt(\DateTimeInterface $moment, string $timezone = 'Africa/Accra'): bool
    {
        if (! $this->quiet_hours) {
            return false;
        }

        $hour = (int) \Carbon\CarbonImmutable::instance($moment)->setTimezone($timezone)->format('G');

        return $this->quiet_start <= $this->quiet_end
            ? $hour >= $this->quiet_start && $hour < $this->quiet_end
            : $hour >= $this->quiet_start || $hour < $this->quiet_end;
    }
}
