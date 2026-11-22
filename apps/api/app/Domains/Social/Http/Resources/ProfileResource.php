<?php

namespace App\Domains\Social\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Another student's profile as the viewer sees it. Expects follower and post counts loaded.
 *
 * @mixin \App\Models\User
 */
class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $visible = (bool) $this->profile_visible;

        return [
            ...(new AuthorResource($this->resource))->toArray($request),
            'avatar_url' => $this->profile?->avatar?->url('medium'),
            'bio' => $visible ? $this->profile?->bio : null,
            'is_restricted' => ! $visible,
            'campus' => $this->primaryMembership?->campus?->short_name,
            'is_campus_verified' => $this->isCampusVerified(),
            'counts' => [
                'followers' => $this->followers_count,
                'following' => $this->following_count,
                'posts' => $this->posts_count,
            ],
            'viewer' => [
                'is_self' => $viewer?->is($this->resource) ?? false,
                'is_following' => (bool) $this->viewer_follows,
                'is_blocked' => (bool) $this->viewer_blocked,
                'follows_you' => (bool) $this->follows_viewer,
                'is_friend' => (bool) $this->viewer_follows && (bool) $this->follows_viewer,
            ],
        ];
    }
}
