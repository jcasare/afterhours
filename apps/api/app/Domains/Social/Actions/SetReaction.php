<?php

namespace App\Domains\Social\Actions;

use App\Domains\Social\Enums\ReactionType;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SetReaction
{
    /** Pass null to remove the reaction. Idempotent either way. */
    public function __invoke(User $user, Post $post, ?ReactionType $type): void
    {
        DB::transaction(function () use ($user, $post, $type) {
            $existing = $post->reactions()->where('user_id', $user->id)->lockForUpdate()->first();

            if ($type === null) {
                if ($existing) {
                    $existing->delete();
                    $post->decrement('reactions_count');
                }

                return;
            }

            if ($existing) {
                $existing->update(['type' => $type]);

                return;
            }

            $post->reactions()->create(['user_id' => $user->id, 'type' => $type]);
            $post->increment('reactions_count');
        });
    }
}
