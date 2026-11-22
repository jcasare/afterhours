<?php

namespace App\Domains\Notifications\Enums;

enum ActivityType: string
{
    case Reaction = 'reaction';
    case Comment = 'comment';
    case Reply = 'reply';
    case Follow = 'follow';
    case Mention = 'mention';
    case ClubApproved = 'club_approved';
    case ClubRejected = 'club_rejected';
    case ClubJoinRequest = 'club_join_request';
    case ClubJoined = 'club_joined';

    public function settingColumn(): string
    {
        return match ($this) {
            self::Reaction => 'push_reactions',
            self::Comment => 'push_comments',
            self::Reply => 'push_replies',
            self::Follow => 'push_follows',
            self::Mention => 'push_mentions',
            self::ClubApproved, self::ClubRejected, self::ClubJoinRequest, self::ClubJoined => 'push_clubs',
        };
    }

    /** "Ama 🔥 your post", "Ama and 3 others 🔥 your post", "Kofi replied: “…”" */
    public function sentence(string $actor, int $others, ?string $preview): string
    {
        $who = $others > 0 ? "{$actor} and {$others} ".($others === 1 ? 'other' : 'others') : $actor;
        $quote = $preview ? ': “'.mb_strimwidth($preview, 0, 80, '…').'”' : '';

        return match ($this) {
            self::Reaction => "{$who} reacted to your post",
            self::Comment => "{$who} commented{$quote}",
            self::Reply => "{$who} replied{$quote}",
            self::Follow => "{$who} started following you",
            self::Mention => "{$who} mentioned you{$quote}",
            // Club items carry the club name as the preview.
            self::ClubApproved => "{$preview} is live. Invite your people",
            self::ClubRejected => "{$preview} needs changes before it goes live",
            self::ClubJoinRequest => "{$who} asked to join {$preview}",
            self::ClubJoined => "You're in {$preview}",
        };
    }
}
