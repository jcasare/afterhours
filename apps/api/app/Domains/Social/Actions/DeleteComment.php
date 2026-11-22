<?php

namespace App\Domains\Social\Actions;

use App\Domains\Social\Models\Comment;
use Illuminate\Support\Facades\DB;

final class DeleteComment
{
    public function __invoke(Comment $comment): void
    {
        DB::transaction(function () use ($comment) {
            // Replies go with their thread, and the post count drops by all of them.
            $removed = 1 + $comment->replies()->count();
            $comment->replies()->delete();
            $comment->delete();
            $comment->media?->delete();

            $comment->post()->decrement('comments_count', $removed);
            $comment->parent?->decrement('replies_count');
        });
    }
}
