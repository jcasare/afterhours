<?php

namespace App\Domains\Messaging\Http\Resources;

use App\Domains\Messaging\Enums\ConversationType;
use App\Domains\Social\Http\Resources\AuthorResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The inbox row as the viewer sees it. Expects viewer_state, viewer_muted_until, unread_count,
 * lastMessage and members loaded (see ConversationController::inboxQuery).
 *
 * @mixin \App\Domains\Messaging\Models\Conversation
 */
class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $others = $this->members->reject(fn ($m) => $m->is($viewer))->values();
        $last = $this->lastMessage;

        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->type === ConversationType::Group ? $this->title : ($others->first()?->display_name ?? 'Deleted account'),
            'members' => AuthorResource::collection($others->take(5)),
            'members_count' => $others->count() + 1,
            'state' => $this->viewer_state,
            'muted' => $this->viewer_muted_until !== null && now()->lt($this->viewer_muted_until),
            'unread_count' => min(99, (int) $this->unread_count),
            'last_message' => $last ? [
                'id' => $last->id,
                'type' => $last->type,
                'preview' => $last->deleted_at ? 'Message deleted' : ($last->body ? mb_strimwidth($last->body, 0, 80, '…') : null),
                'is_mine' => $last->sender_id === $viewer->id,
                'created_at' => $last->created_at,
            ] : null,
            'last_message_at' => $this->last_message_at,
        ];
    }
}
