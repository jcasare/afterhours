<?php

namespace App\Domains\Notifications\Http\Resources;

use App\Domains\Notifications\Jobs\ActivityLinks;
use App\Domains\Social\Http\Resources\AuthorResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Expects `actors` (a collection of the latest actors, newest first) set by the controller.
 *
 * @mixin \App\Domains\Notifications\Models\ActivityItem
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
            'actors' => AuthorResource::collection($actors),
            'actors_count' => $this->actors_count,
            'text' => $this->type->sentence($actors->first()?->display_name ?? 'Someone', $this->actors_count - 1, $this->preview),
            'url' => ActivityLinks::for($this->resource, $actors->first()),
            'read' => $this->read_at !== null,
            'updated_at' => $this->updated_at,
        ];
    }
}
