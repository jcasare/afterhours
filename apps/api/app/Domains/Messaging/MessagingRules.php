<?php

namespace App\Domains\Messaging;

use App\Domains\Identity\Enums\Audience;
use App\Domains\Identity\Enums\UserStatus;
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
