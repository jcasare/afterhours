<?php

namespace App\Domains\Social\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row in followers and following lists. Expects viewer_follows and follows_viewer loaded.
 *
 * @mixin \App\Models\User
 */
class PersonResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...(new AuthorResource($this->resource))->toArray($request),
            'viewer' => [
                'is_self' => $request->user()?->is($this->resource) ?? false,
                'is_following' => (bool) $this->viewer_follows,
                'follows_you' => (bool) $this->follows_viewer,
            ],
        ];
    }
}
