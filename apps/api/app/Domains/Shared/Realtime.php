<?php

namespace App\Domains\Shared;

use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Throwable;

/**
 * Live updates are a nicety on top of the API: if the socket server is down,
 * the request still succeeds and clients catch up on their next fetch.
 */
final class Realtime
{
    public static function emit(ShouldBroadcastNow $event): void
    {
        try {
            broadcast($event);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
