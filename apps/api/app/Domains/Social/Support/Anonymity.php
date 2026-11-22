<?php

namespace App\Domains\Social\Support;

use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Models\User;

/**
 * Who you are under a post. Your first comment fixes it: anonymous stays anonymous for
 * every later comment and reply there, and named stays named. The anonymous author of a
 * post is always "Author" in its thread.
 */
final class Anonymity
{
    public const AUTHOR = 'Author';

    public const POST_NAME = 'Anonymous';

    private const ANIMALS = [
        'Fox', 'Owl', 'Panda', 'Koala', 'Otter', 'Tiger', 'Falcon', 'Dolphin', 'Gecko', 'Lynx',
        'Raven', 'Hippo', 'Zebra', 'Jaguar', 'Parrot', 'Badger', 'Heron', 'Bison', 'Lemur', 'Mantis',
        'Turtle', 'Cheetah', 'Penguin', 'Wolf', 'Kudu', 'Rhino', 'Crane', 'Antelope', 'Eagle', 'Hedgehog',
        'Meerkat', 'Pelican', 'Gorilla', 'Chameleon', 'Squirrel', 'Lion', 'Seal', 'Ibis', 'Moose', 'Sparrow',
    ];

    /**
     * The identity this person comments with on this post: ['anonymous' => bool, 'alias' => ?string, 'locked' => bool].
     *
     * @return array{anonymous: bool, alias: ?string, locked: bool}
     */
    public static function identity(User $user, Post $post): array
    {
        if ($post->author_id === $user->id) {
            return ['anonymous' => $post->is_anonymous, 'alias' => $post->is_anonymous ? self::AUTHOR : null, 'locked' => true];
        }

        $first = Comment::withTrashed()
            ->where('post_id', $post->id)
            ->where('author_id', $user->id)
            ->oldest()
            ->first(['anon_alias']);

        return $first
            ? ['anonymous' => $first->anon_alias !== null, 'alias' => $first->anon_alias, 'locked' => true]
            : ['anonymous' => false, 'alias' => null, 'locked' => false];
    }

    /** The alias to store on a new comment, or null for a named one. */
    public static function aliasFor(User $user, Post $post, bool $wantsAnonymous): ?string
    {
        $identity = self::identity($user, $post);

        // Locked identities win silently: once anonymous here, always anonymous here.
        if ($identity['locked']) {
            return $identity['alias'];
        }

        return $wantsAnonymous ? self::freshAlias($post) : null;
    }

    private static function freshAlias(Post $post): string
    {
        $taken = Comment::withTrashed()->where('post_id', $post->id)->whereNotNull('anon_alias')->distinct()->pluck('anon_alias')->all();
        $free = array_values(array_diff(array_map(fn ($a) => "Anonymous {$a}", self::ANIMALS), $taken));

        if ($free) {
            return $free[random_int(0, count($free) - 1)];
        }

        // Past 40 anonymous people in one thread, number them.
        return 'Anonymous '.self::ANIMALS[random_int(0, count(self::ANIMALS) - 1)].' '.(count($taken) + 1);
    }

    /** The author block shown for anonymous content. */
    public static function author(string $name, bool $isAuthor = false): array
    {
        return [
            'id' => 'anonymous',
            'username' => null,
            'display_name' => $name,
            'avatar_url' => null,
            'is_anonymous' => true,
            'is_post_author' => $isAuthor,
        ];
    }
}
