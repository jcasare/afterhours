<?php

namespace App\Domains\Notifications\Jobs;

use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Notifications\Push\ExpoPush;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Arr;

class SendActivityPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $activityId) {}

    public function handle(ExpoPush $push): void
    {
        $item = ActivityItem::with('user.devices')->find($this->activityId);
        if (! $item) {
            return;
        }

        $tokens = $item->user->devices->pluck('push_token')->filter()->values();
        if ($tokens->isEmpty()) {
            return;
        }

        $actor = User::find(Arr::last($item->actor_ids));
        $badge = ActivityItem::where('user_id', $item->user_id)->whereNull('read_at')->count();
        $body = $item->type->sentence($item->actor_alias ?? $actor?->display_name ?? 'Someone', $item->actors_count - 1, $item->preview);

        $push->send($tokens->map(fn (string $token) => [
            'to' => $token,
            'title' => config('app.name'),
            'body' => $body,
            'sound' => 'default',
            'badge' => $badge,
            'data' => ['url' => ActivityLinks::for($item, $actor)],
        ])->all());
    }
}
