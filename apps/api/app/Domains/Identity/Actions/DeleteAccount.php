<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Permanently deletes an account and everything it owns. Required by App Store review and the
 * Ghana Data Protection Act. Counters on other people's posts and threads are recomputed.
 */
final class DeleteAccount
{
    public function __invoke(User $user): void
    {
        $touchedPosts = Post::query()
            ->whereIn('id', $user->hasMany(Comment::class, 'author_id')->select('post_id'))
            ->orWhereIn('id', DB::table('reactions')->select('post_id')->where('user_id', $user->id))
            ->pluck('id');
        $touchedThreads = Comment::where('author_id', $user->id)->whereNotNull('parent_id')->pluck('parent_id');

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            // Model deletes so stored image files go too.
            $user->media()->lazyById()->each->delete();
            // Rows cascade from users: posts, comments, reactions, follows, blocks, memberships, identities.
            $user->delete();
        });

        $this->recountPosts($touchedPosts->all());
        $this->recountThreads($touchedThreads->unique()->all());
    }

    /** @param  list<string>  $ids */
    private function recountPosts(array $ids): void
    {
        foreach (array_chunk($ids, 500) as $chunk) {
            Post::withTrashed()->whereIn('id', $chunk)->update([
                'comments_count' => DB::raw('(select count(*) from comments where comments.post_id = posts.id and comments.deleted_at is null)'),
                'reactions_count' => DB::raw('(select count(*) from reactions where reactions.post_id = posts.id)'),
            ]);
        }
    }

    /** @param  list<string>  $ids */
    private function recountThreads(array $ids): void
    {
        foreach (array_chunk($ids, 500) as $chunk) {
            Comment::withTrashed()->whereIn('id', $chunk)->update([
                'replies_count' => DB::raw('(select count(*) from comments r where r.parent_id = comments.id and r.deleted_at is null)'),
            ]);
        }
    }
}
