<?php

namespace App\Domains\Social\Http\Resources;

use App\Domains\Media\Http\Resources\MediaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Domains\Social\Models\Comment */
class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'body' => $this->body,
            'media' => $this->whenLoaded('media', fn () => $this->media ? new MediaResource($this->media) : null),
            'author' => new AuthorResource($this->author),
            'replies_count' => $this->replies_count,
            'mentions' => $this->whenLoaded('mentionedUsers', fn () => $this->mentionedUsers->map(fn ($u) => ['id' => $u->id, 'username' => $u->username])->values(), []),
            'replies' => self::collection($this->whenLoaded('replies')),
            'viewer' => [
                'can_delete' => $viewer?->id === $this->author_id
                    || $viewer?->id === $this->post?->author_id
                    || (bool) $viewer?->is_staff,
            ],
            'created_at' => $this->created_at,
        ];
    }
}
