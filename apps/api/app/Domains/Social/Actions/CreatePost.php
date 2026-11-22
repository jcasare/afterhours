<?php

namespace App\Domains\Social\Actions;

use App\Domains\Media\MediaPurpose;
use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Enums\PostType;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreatePost
{
    /** @param  list<string>  $mediaIds */
    public function __construct(private readonly LinkTextEntities $entities) {}

    /** Anonymous posts per person per day; protects against pile-ons under a mask. */
    private const ANONYMOUS_DAILY = 3;

    public function __invoke(User $author, PostType $type, ?string $body, PostAudience $audience, array $mediaIds = [], bool $anonymous = false): Post
    {
        if ($anonymous && Post::withTrashed()->where('author_id', $author->id)->where('is_anonymous', true)->where('created_at', '>', now()->subDay())->count() >= self::ANONYMOUS_DAILY) {
            throw ValidationException::withMessages(['anonymous' => 'You can post anonymously '.self::ANONYMOUS_DAILY.' times a day. Try again tomorrow, or post with your name.']);
        }

        $media = $author->media()
            ->where('purpose', MediaPurpose::Post)
            ->whereIn('id', $mediaIds)
            ->whereDoesntHave('posts')
            ->get()
            ->keyBy('id');

        if ($media->count() !== count($mediaIds)) {
            throw ValidationException::withMessages(['media_ids' => 'One of the photos is missing or already used. Try adding it again.']);
        }

        $post = DB::transaction(function () use ($author, $type, $body, $audience, $mediaIds, $media, $anonymous) {
            $post = new Post([
                'campus_id' => $author->primaryMembership->campus_id,
                'type' => $type,
                'body' => $body,
                'audience' => $audience,
                'is_anonymous' => $anonymous,
            ]);
            $post->author()->associate($author)->save();

            foreach ($mediaIds as $position => $id) {
                $post->media()->attach($media[$id], ['position' => $position]);
            }

            return $post;
        });

        $this->entities->forPost($post);

        return $post;
    }
}
