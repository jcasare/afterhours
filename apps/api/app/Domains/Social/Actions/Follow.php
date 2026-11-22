<?php

namespace App\Domains\Social\Actions;

use App\Domains\Notifications\Actions\RecordActivity;
use App\Domains\Notifications\Enums\ActivityType;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class Follow
{
    public function __construct(private readonly RecordActivity $activity) {}

    public function __invoke(User $follower, User $followee): void
    {
        if ($follower->is($followee) || $follower->hasBlockBetween($followee)) {
            throw ValidationException::withMessages(['username' => 'You cannot follow this account.']);
        }

        $changes = $follower->following()->syncWithoutDetaching([$followee->id]);

        if ($changes['attached']) {
            ($this->activity)($followee, ActivityType::Follow, $follower);
        }
    }
}
