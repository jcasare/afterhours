<?php

namespace App\Domains\Notifications\Models;

use App\Domains\Notifications\Enums\ActivityType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityItem extends Model
{
    use MassPrunable;

    /** Activity older than 90 days is removed daily. */
    public function prunable(): Builder
    {
        return static::where('updated_at', '<', now()->subDays(90));
    }

    protected $fillable = ['type', 'subject_type', 'subject_id', 'group_key', 'actor_ids', 'actors_count', 'preview', 'read_at', 'actor_alias'];

    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'actor_ids' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
