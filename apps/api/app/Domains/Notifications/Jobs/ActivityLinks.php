<?php

namespace App\Domains\Notifications\Jobs;

use App\Domains\Clubs\Models\Club;
use App\Domains\Notifications\Enums\ActivityType;
use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Social\Models\Comment;
use App\Models\User;

/** In-app paths a notification opens. Mirrors the app's routes. */
final class ActivityLinks
{
    public static function for(ActivityItem $item, ?User $lastActor): string
    {
        if ($item->type === ActivityType::Follow) {
            return $item->actors_count === 1 && $lastActor?->username ? "/u/{$lastActor->username}" : '/activity';
        }

        if ($item->subject_type === 'club') {
            $handle = Club::whereKey($item->subject_id)->value('handle');

            return match (true) {
                ! $handle => '/activity',
                $item->type === ActivityType::ClubJoinRequest => "/c/{$handle}/requests",
                default => "/c/{$handle}",
            };
        }

        $postId = $item->subject_type === 'comment'
            ? Comment::withTrashed()->whereKey($item->subject_id)->value('post_id')
            : $item->subject_id;

        return $postId ? "/post/{$postId}" : '/activity';
    }
}
