<?php

namespace App\Domains\Messaging\Models;

use App\Domains\Messaging\Enums\ParticipantState;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationParticipant extends Model
{
    protected $fillable = ['user_id', 'role', 'state', 'last_read_message_id', 'muted_until'];

    protected $attributes = ['role' => 'member', 'state' => 'active'];

    protected function casts(): array
    {
        return ['state' => ParticipantState::class, 'muted_until' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isMuted(): bool
    {
        return $this->muted_until?->isFuture() ?? false;
    }
}
