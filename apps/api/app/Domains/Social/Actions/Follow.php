<?php

namespace App\Domains\Social\Actions;

use App\Models\User;
use Illuminate\Validation\ValidationException;

final class Follow
{
    public function __invoke(User $follower, User $followee): void
    {
        if ($follower->is($followee) || $follower->hasBlockBetween($followee)) {
            throw ValidationException::withMessages(['username' => 'You cannot follow this account.']);
        }

        $follower->following()->syncWithoutDetaching([$followee->id]);
    }
}
