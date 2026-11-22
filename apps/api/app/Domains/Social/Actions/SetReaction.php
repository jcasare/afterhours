<?php

namespace App\Domains\Social\Actions;

use App\Domains\Notifications\Actions\RecordActivity;
use App\Domains\Notifications\Enums\ActivityType;
use App\Domains\Social\Enums\ReactionType;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SetReaction
{
    /** Pass null to remove the reaction. Idempotent either way. */
    public function __construct(private readonly RecordActivity $activity) {}

    public function __invoke(User $user, Post $post, ?ReactionType $type): void
    {
        $isNew = DB::transaction(function () use ($user, $post, $type) {
            $existing = $post->reactions()->where('user_id', $user->id)->lockForUpdate()->first();

            if ($type === null) {
                if ($existing) {
                    $existing->delete();
                    $post->decrement('reactions_count');
                }

                return false;
            }

            if ($existing) {
                $existing->update(['type' => $type]);

                return false;
            }

            $post->reactions()->create(['user_id' => $user->id, 'type' => $type]);
            $post->increment('reactions_count');

            return true;
        });

        // Changing a reaction doesn't ping the author again.
        if ($isNew) {
            ($this->activity)($post->author, ActivityType::Reaction, $user, $post);
        }
    }
}
