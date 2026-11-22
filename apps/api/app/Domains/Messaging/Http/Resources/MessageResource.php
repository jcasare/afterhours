<?php

namespace App\Domains\Messaging\Http\Resources;

use App\Domains\Media\Http\Resources\MediaResource;
use App\Domains\Social\Http\Resources\AuthorResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Set `hide_media` when the viewer has not accepted the request: photos and videos stay hidden.
 *
 * @mixin \App\Domains\Messaging\Models\Message
 */
class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewerId = $request->user()?->id;
        $deleted = $this->deleted_at !== null;
        $reactions = $this->relationLoaded('reactions') ? $this->reactions : collect();

        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'type' => $this->type,
            'body' => $deleted ? null : $this->body,
            'sender' => $this->sender ? new AuthorResource($this->sender) : null,
            'is_mine' => $this->sender_id === $viewerId,
            'media' => $deleted || ! $this->media ? null : ($this->hide_media ? null : new MediaResource($this->media)),
            'media_hidden' => ! $deleted && $this->media && (bool) $this->hide_media,
            'reply_to' => $this->replyTo ? [
                'id' => $this->replyTo->id,
                'preview' => $this->replyTo->deleted_at ? 'Message deleted' : mb_strimwidth((string) ($this->replyTo->body ?? ucfirst($this->replyTo->type->value)), 0, 80, '…'),
                'sender_name' => $this->replyTo->sender?->display_name,
            ] : null,
            'reactions' => $reactions->groupBy(fn ($r) => $r->type)->map(fn ($group, $type) => [
                'type' => $type,
                'count' => $group->count(),
                'mine' => $group->contains('user_id', $viewerId),
            ])->values(),
            'deleted' => $deleted,
            'created_at' => $this->created_at,
        ];
    }
}
