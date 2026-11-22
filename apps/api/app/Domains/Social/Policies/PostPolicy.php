<?php

namespace App\Domains\Social\Policies;

use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PostPolicy
{
    /** Invisible posts look missing, so followers-only posts and blocks leak nothing. */
    public function view(User $user, Post $post): Response
    {
        return Post::query()->visibleTo($user)->whereKey($post->getKey())->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function create(User $user): Response
    {
        return $user->isCampusVerified()
            ? Response::allow()
            : Response::deny('Verify your campus email to post.');
    }

    public function delete(User $user, Post $post): bool
    {
        return $post->author_id === $user->id || $user->is_staff;
    }
}
