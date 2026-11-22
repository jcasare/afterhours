<?php

namespace App\Domains\Messaging\Events;

use App\Domains\Messaging\Enums\ParticipantState;
use App\Domains\Messaging\Models\Conversation;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * A small "something changed" signal. Payloads carry ids only; clients refetch
 * through the API, so per-viewer rules (hidden request media, blocks) live in one place.
 */
final class ConversationEvent implements ShouldBroadcastNow
{
    /** @var list<string> */
    private array $userIds;

    public function __construct(
        public readonly string $name,
        public readonly string $conversationId,
        public readonly array $payload = [],
    ) {
        $this->userIds = Conversation::find($conversationId)?->participants()
            ->where('state', '!=', ParticipantState::Left)
            ->pluck('user_id')->all() ?? [];
    }

    public static function emit(string $name, string $conversationId, array $payload = []): void
    {
        \App\Domains\Shared\Realtime::emit(new self($name, $conversationId, $payload));
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("conversations.{$this->conversationId}"),
            ...array_map(fn ($id) => new PrivateChannel("users.{$id}"), $this->userIds),
        ];
    }

    public function broadcastAs(): string
    {
        return $this->name;
    }

    public function broadcastWith(): array
    {
        return ['conversation_id' => $this->conversationId, ...$this->payload];
    }
}
