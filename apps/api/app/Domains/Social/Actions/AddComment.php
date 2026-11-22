<?php

namespace App\Domains\Social\Actions;

use App\Domains\Media\MediaPurpose;
use App\Domains\Notifications\Actions\RecordActivity;
use App\Domains\Notifications\Enums\ActivityType;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Domains\Social\Support\Anonymity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AddComment
{
    public function __construct(
        private readonly RecordActivity $activity,
        private readonly LinkTextEntities $entities,
    ) {}

    public function __invoke(User $author, Post $post, ?string $body, ?string $parentId = null, ?string $mediaId = null, bool $anonymous = false): Comment
    {
        $alias = Anonymity::aliasFor($author, $post, $anonymous);

        $voice = $mediaId ? $author->media()->where('purpose', MediaPurpose::Comment)->where('kind', 'audio')->find($mediaId) : null;
        if ($mediaId && (! $voice || Comment::where('media_id', $voice->id)->exists())) {
            throw ValidationException::withMessages(['media_id' => 'That voice note is missing or already posted. Record it again.']);
        }

        $parent = $parentId ? $post->comments()->find($parentId) : null;

        if ($parentId && ! $parent) {
            throw ValidationException::withMessages(['parent_id' => 'That comment is no longer available.']);
        }

        // Threads stay one level deep: a reply to a reply joins the same thread.
        $root = $parent?->parent_id ? $parent->parent : $parent;

        $comment = DB::transaction(function () use ($author, $post, $body, $root, $voice, $alias) {
            $comment = $post->comments()->create([
                'author_id' => $author->id,
                'anon_alias' => $alias,
                'parent_id' => $root?->id,
                'body' => $body,
                'media_id' => $voice?->id,
            ]);

            $post->increment('comments_count');
            $root?->increment('replies_count');

            return $comment;
        });

        $preview = $body ?: ($voice ? '🎤 Voice note' : null);

        // Replies tell the thread starter; the post author hears about every comment, but only once.
        if ($root) {
            ($this->activity)($root->author, ActivityType::Reply, $author, $root, $preview, $alias);
        }
        if (! $root || ! $root->author->is($post->author)) {
            ($this->activity)($post->author, ActivityType::Comment, $author, $post, $preview, $alias);
        }

        $this->entities->forComment($comment);

        return $comment;
    }
}
