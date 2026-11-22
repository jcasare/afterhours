<?php

namespace App\Domains\Notifications\Push;

use App\Domains\Notifications\Enums\ActivityType;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Whether an activity may become a push: per-type switch, quiet hours, a daily cap, and
 * one ping per group every few minutes. In-app activity is always recorded regardless.
 */
final class PushPolicy
{
    private const DAILY_CAP = 20;

    private const COLLAPSE_SECONDS = 600;

    public function __construct(private readonly Cache $cache) {}

    public function allows(User $recipient, ActivityType $type, string $groupKey): bool
    {
        $settings = $recipient->notificationSettings();

        if (! $settings->{$type->settingColumn()} || $settings->isQuietAt(now())) {
            return false;
        }

        // add() is atomic: only the first activity in the window for this group pings.
        if (! $this->cache->add("push:collapse:{$recipient->id}:{$groupKey}", true, self::COLLAPSE_SECONDS)) {
            return false;
        }

        $day = "push:count:{$recipient->id}:".now('Africa/Accra')->toDateString();
        $this->cache->add($day, 0, 86_400 * 2);

        return $this->cache->increment($day) <= self::DAILY_CAP;
    }
}
