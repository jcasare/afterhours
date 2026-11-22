<?php

namespace App\Domains\Social\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Lets every open feed drop a post the moment it is deleted or taken down. Only the id leaves the server. */
final class PostRemoved implements ShouldBroadcastNow
{
    public function __construct(public readonly string $postId) {}

    public function broadcastOn(): Channel
    {
        return new Channel('posts');
    }

    public function broadcastAs(): string
    {
        return 'post.removed';
    }

    public function broadcastWith(): array
    {
        return ['id' => $this->postId];
    }
}
