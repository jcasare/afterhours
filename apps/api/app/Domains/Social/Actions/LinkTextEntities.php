<?php

namespace App\Domains\Social\Actions;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Notifications\Actions\RecordActivity;
use App\Domains\Notifications\Enums\ActivityType;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Hashtag;
use App\Domains\Social\Models\Post;
use App\Domains\Social\Support\Anonymity;
use App\Domains\Social\Support\TextEntities;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Links a new post's hashtags, and notifies people @mentioned in a post or comment. A mention
 * only counts when the person can actually see the post, so mentions never leak private posts.
 */
final class LinkTextEntities
{
    public function __construct(private readonly RecordActivity $activity) {}

    public function forPost(Post $post): void
    {
        $tags = TextEntities::hashtags($post->body);

        DB::transaction(function () use ($post, $tags) {
            foreach ($tags as ['tag' => $tag, 'display' => $display]) {
                $hashtag = Hashtag::firstOrCreate(['tag' => $tag], ['display' => $display]);
                $hashtag->forceFill(['posts_count' => $hashtag->posts_count + 1, 'last_used_at' => now()])->save();
                $post->hashtags()->attach($hashtag->id, ['campus_id' => $post->campus_id, 'created_at' => $post->created_at]);
            }
        });

        $this->mention($post, $post, $post->author, $post->body);
    }

    public function forComment(Comment $comment): void
    {
        $this->mention($comment, $comment->post, $comment->author, $comment->body);
    }

    private function mention(Post|Comment $subject, Post $post, User $author, ?string $text): void
    {
        $usernames = TextEntities::mentions($text);
        if (! $usernames) {
            return;
        }

        $people = User::whereIn('username', $usernames)
            ->where('status', UserStatus::Active)
            ->whereKeyNot($author->id)
            ->get()
            ->filter(fn (User $user) => Post::query()->visibleTo($user)->whereKey($post->id)->exists());

        foreach ($people as $user) {
            DB::table('mentions')->insertOrIgnore([
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
                'user_id' => $user->id,
                'created_at' => now(),
            ]);
            $alias = $subject instanceof Comment ? $subject->anon_alias : ($subject->is_anonymous ? Anonymity::POST_NAME : null);
            ($this->activity)($user, ActivityType::Mention, $author, $subject, $text, $alias);
        }
    }
}
