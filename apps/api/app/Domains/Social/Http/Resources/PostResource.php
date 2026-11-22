<?php

namespace App\Domains\Social\Http\Resources;

use App\Domains\Media\Http\Resources\MediaResource;
use App\Domains\Social\Models\Post;
use App\Domains\Social\Support\Anonymity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expects FeedQuery::withViewerContext() so viewer fields cost no extra queries.
 *
 * @mixin Post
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
            'is_anonymous' => $this->is_anonymous,
            'author' => $this->is_anonymous ? Anonymity::author(Anonymity::POST_NAME) : new AuthorResource($this->author),
            'media' => MediaResource::collection($this->media),
            'hashtags' => $this->whenLoaded('hashtags', fn () => $this->hashtags->pluck('display')->values(), []),
            // Only real, visible mentions; the app links just these, so typos stay plain text.
            'mentions' => $this->whenLoaded('mentionedUsers', fn () => $this->mentionedUsers->map(fn ($u) => ['id' => $u->id, 'username' => $u->username])->values(), []),
            'counts' => [
                'reactions' => $this->reactions_count,
                'comments' => $this->comments_count,
            ],
            'viewer' => [
                'reaction' => $this->relationLoaded('reactions') ? $this->reactions->first()?->type : null,
                'can_delete' => (bool) $viewer?->can('delete', $this->resource),
                // Only ever true for the author, so it reveals nothing to anyone else.
                'is_author' => $viewer?->id === $this->author_id,
                'comment_identity' => $this->when($this->comment_identity !== null, fn () => $this->comment_identity),
            ],
            'created_at' => $this->created_at,
        ];
    }
}
