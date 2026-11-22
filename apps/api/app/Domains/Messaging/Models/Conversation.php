<?php

namespace App\Domains\Messaging\Models;

use App\Domains\Messaging\Enums\ConversationType;
use App\Domains\Messaging\Enums\ParticipantState;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasUlids;

    protected $fillable = ['type', 'title', 'direct_key', 'created_by', 'last_message_at'];

    protected function casts(): array
    {
        return ['type' => ConversationType::class, 'last_message_at' => 'datetime'];
    }

    public static function directKey(User $a, User $b): string
    {
        return collect([$a->id, $b->id])->sort()->implode(':');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')
            ->withPivot(['state', 'role', 'last_read_message_id', 'muted_until'])
            ->wherePivot('state', '!=', ParticipantState::Left->value);
    }

    public function lastMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function participantFor(User $user): ?ConversationParticipant
    {
        return $this->participants->firstWhere('user_id', $user->id)
            ?? $this->participants()->where('user_id', $user->id)->first();
    }
}
