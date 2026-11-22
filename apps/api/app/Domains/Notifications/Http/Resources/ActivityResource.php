<?php

namespace App\Domains\Notifications\Http\Resources;

use App\Domains\Notifications\Jobs\ActivityLinks;
use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Social\Http\Resources\AuthorResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Expects `actors` (a collection of the latest actors, newest first) set by the controller.
 *
 * @mixin ActivityItem
 */
class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Collection<int, User> $actors */
        $actors = $this->actors ?? collect();

        return [
            'id' => $this->id,
            'type' => $this->type,
            'actors' => $this->actor_alias ? [] : AuthorResource::collection($actors),
            'actors_count' => $this->actors_count,
            'is_anonymous' => $this->actor_alias !== null,
            'text' => $this->type->sentence($this->actor_alias ?? $actors->first()?->display_name ?? 'Someone', $this->actors_count - 1, $this->preview),
            'url' => ActivityLinks::for($this->resource, $actors->first()),
            'read' => $this->read_at !== null,
            'updated_at' => $this->updated_at,
        ];
    }
}
