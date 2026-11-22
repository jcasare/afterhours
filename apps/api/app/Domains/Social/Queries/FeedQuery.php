<?php

namespace App\Domains\Social\Queries;

use App\Domains\Social\Enums\FeedTab;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class FeedQuery
{
    public function for(User $viewer, FeedTab $tab): Builder
    {
        $campusId = $viewer->primaryMembership?->campus_id;

        return self::withViewerContext(Post::query()->visibleTo($viewer), $viewer)
            ->when($tab === FeedTab::Following, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereIn('posts.author_id', $viewer->following()->select('users.id'))
                ->orWhere('posts.author_id', $viewer->id)))
            ->when($tab !== FeedTab::Following, fn (Builder $q) => $q->onCampus($campusId))
            ->orderByDesc('posts.created_at')
            ->orderByDesc('posts.id');
    }

    public function byAuthor(User $viewer, User $author): Builder
    {
        return self::withViewerContext(Post::query()->visibleTo($viewer), $viewer)
            ->where('posts.author_id', $author->id)
            ->orderByDesc('posts.created_at')
            ->orderByDesc('posts.id');
    }

    /** Everything PostResource needs, loaded once per page. */
    public static function withViewerContext(Builder $query, User $viewer): Builder
    {
        return $query->with([
            'author.profile.avatar',
            'media',
            'hashtags:id,tag,display',
            'mentionedUsers:id,username',
            'reactions' => fn ($q) => $q->where('user_id', $viewer->id),
        ]);
    }
}
