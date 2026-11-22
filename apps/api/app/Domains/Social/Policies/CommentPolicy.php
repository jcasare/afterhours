<?php

namespace App\Domains\Social\Policies;

use App\Domains\Social\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->author_id === $user->id
            || $comment->post->author_id === $user->id
            || $user->is_staff;
    }
}
