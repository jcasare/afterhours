<?php

use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\MessagingRules;
use App\Domains\Messaging\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('users.{id}', fn (User $user, string $id) => $user->id === $id);

Broadcast::channel('conversations.{id}', fn (User $user, string $id) => ConversationParticipant::where('conversation_id', $id)
    ->where('user_id', $user->id)
    ->where('state', '!=', ParticipantState::Left)
    ->exists());

// Typing signals carry no text, but still only flow between people who have accepted each other.
Broadcast::channel('typing.{id}', fn (User $user, string $id) => app(MessagingRules::class)->canShareTyping($user, $id));
