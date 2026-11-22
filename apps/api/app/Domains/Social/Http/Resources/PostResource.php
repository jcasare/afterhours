<?php

namespace App\Domains\Social\Http\Resources;

use App\Domains\Media\Http\Resources\MediaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expects FeedQuery::withViewerContext() so viewer fields cost no extra queries.
 *
 * @mixin \App\Domains\Social\Models\Post
 */
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'type' => $this->type,
            'body' => $this->body,
            'audience' => $this->audience,
            'author' => new AuthorResource($this->author),
            'media' => MediaResource::collection($this->media),
            'counts' => [
                'reactions' => $this->reactions_count,
                'comments' => $this->comments_count,
            ],
            'viewer' => [
                'reaction' => $this->relationLoaded('reactions') ? $this->reactions->first()?->type : null,
                'can_delete' => (bool) $viewer?->can('delete', $this->resource),
            ],
            'created_at' => $this->created_at,
        ];
    }
}
