<?php

namespace App\Domains\Messaging;

use App\Domains\Identity\Enums\Audience;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\Models\ConversationParticipant;
use App\Models\User;

/**
 * Who lands in whose inbox. Blocks stop everything; otherwise the recipient's
 * "who can message you" setting decides between the inbox and message requests.
 */
final class MessagingRules
{
    public function canReach(User $sender, User $recipient): bool
    {
        return $recipient->status === UserStatus::Active && ! $sender->hasBlockBetween($recipient);
    }

    /** Everyone in the chat is active (no pending request) and nobody has blocked anybody. */
    public function canShareTyping(User $user, string $conversationId): bool
    {
        $participants = ConversationParticipant::where('conversation_id', $conversationId)
            ->where('state', '!=', ParticipantState::Left)
            ->with('user')
            ->get();

        $mine = $participants->firstWhere('user_id', $user->id);
        if (! $mine || $participants->contains(fn ($p) => $p->state !== ParticipantState::Active)) {
            return false;
        }

        return $participants->every(fn ($p) => $p->user_id === $user->id || ! $user->hasBlockBetween($p->user));
    }

    /** True when the message goes straight to the inbox; false means it becomes a request. */
    public function goesToInbox(User $sender, User $recipient): bool
    {
        if (! $sender->isCampusVerified()) {
            return false;
        }

        return match ($recipient->profile?->allow_messages_from ?? Audience::Campus) {
            Audience::Everyone => true,
            Audience::Campus => $sender->primaryMembership?->campus_id !== null
                && $sender->primaryMembership->campus_id === $recipient->primaryMembership?->campus_id,
            // "Followers" means people the recipient follows: the ones they chose to trust.
            Audience::Followers => $recipient->following()->whereKey($sender->id)->exists(),
            Audience::Nobody => false,
        };
    }
}
