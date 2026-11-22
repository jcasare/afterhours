<?php

namespace App\Domains\Social\Actions;

use App\Domains\Notifications\Actions\RecordActivity;
use App\Domains\Notifications\Enums\ActivityType;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AddComment
{
    public function __construct(
        private readonly RecordActivity $activity,
        private readonly LinkTextEntities $entities,
    ) {}

    public function __invoke(User $author, Post $post, string $body, ?string $parentId = null): Comment
    {
        $parent = $parentId ? $post->comments()->find($parentId) : null;

        if ($parentId && ! $parent) {
            throw ValidationException::withMessages(['parent_id' => 'That comment is no longer available.']);
        }

        // Threads stay one level deep: a reply to a reply joins the same thread.
        $root = $parent?->parent_id ? $parent->parent : $parent;

        $comment = DB::transaction(function () use ($author, $post, $body, $root) {
            $comment = $post->comments()->create([
                'author_id' => $author->id,
                'parent_id' => $root?->id,
                'body' => $body,
            ]);

            $post->increment('comments_count');
            $root?->increment('replies_count');

            return $comment;
        });

        // Replies tell the thread starter; the post author hears about every comment, but only once.
        if ($root) {
            ($this->activity)($root->author, ActivityType::Reply, $author, $root, $body);
        }
        if (! $root || ! $root->author->is($post->author)) {
            ($this->activity)($post->author, ActivityType::Comment, $author, $post, $body);
        }

        $this->entities->forComment($comment);

        return $comment;
    }
}
