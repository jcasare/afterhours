<?php

namespace App\Domains\Social\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The public face of a user on posts and comments.
 *
 * @mixin \App\Models\User
 */
class AuthorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'display_name' => $this->display_name ?? $this->username,
            'avatar_url' => $this->profile?->avatar?->url('thumb'),
        ];
    }
}
