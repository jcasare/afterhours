<?php

namespace App\Domains\Notifications\Actions;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Notifications\Enums\ActivityType;
use App\Domains\Notifications\Jobs\SendActivityPush;
use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Notifications\Push\PushPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Adds an actor to the recipient's unread group for this subject, or starts a new group.
 * Nobody is notified about their own actions, by suspended accounts, or across a block.
 */
final class RecordActivity
{
    private const MAX_ACTORS = 50;

    public function __construct(private readonly PushPolicy $policy) {}

    /** $actorAlias masks the actor for anonymous content; those items never merge with named ones. */
    public function __invoke(User $recipient, ActivityType $type, User $actor, ?Model $subject = null, ?string $preview = null, ?string $actorAlias = null): void
    {
        if ($recipient->is($actor)
            || $recipient->status !== UserStatus::Active
            || $actor->status !== UserStatus::Active
            || $recipient->hasBlockBetween($actor)) {
            return;
        }

        $groupKey = ($subject ? "{$type->value}:{$subject->getMorphClass()}:{$subject->getKey()}" : $type->value).($actorAlias ? ':anon' : '');

        $item = DB::transaction(function () use ($recipient, $type, $actor, $subject, $preview, $groupKey, $actorAlias) {
            $item = ActivityItem::where('user_id', $recipient->id)
                ->where('group_key', $groupKey)
                ->whereNull('read_at')
                ->lockForUpdate()
                ->first();

            if ($item) {
                // Re-reacting or commenting twice moves the actor to the front without double counting.
                $actors = array_values(array_diff($item->actor_ids, [$actor->id]));
                $actors[] = $actor->id;
                $item->actor_ids = array_slice($actors, -self::MAX_ACTORS);
                $item->actors_count = in_array($actor->id, $item->getOriginal('actor_ids'), true) ? $item->actors_count : $item->actors_count + 1;
                $item->preview = $preview ?? $item->preview;
                $item->actor_alias = $actorAlias;
                $item->touch();

                return $item;
            }

            $item = new ActivityItem([
                'type' => $type,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'group_key' => $groupKey,
                'actor_ids' => [$actor->id],
                'actors_count' => 1,
                'actor_alias' => $actorAlias,
                'preview' => $preview ? mb_substr($preview, 0, 160) : null,
            ]);
            $item->user()->associate($recipient)->save();

            return $item;
        });

        if ($this->policy->allows($recipient, $type, $groupKey)) {
            SendActivityPush::dispatch($item->id)->afterCommit();
        }
    }
}
