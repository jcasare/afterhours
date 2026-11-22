<?php

namespace App\Domains\Identity\Http\Resources;

use App\Domains\Campus\Http\Resources\CampusResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * The signed-in user's own account, including private contact details.
 *
 * @mixin \App\Models\User
 */
class MeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing('profile', 'primaryMembership.campus');
        $membership = $this->primaryMembership;

        return [
            'id' => $this->id,
            'username' => $this->username,
            'display_name' => $this->display_name,
            'avatar_url' => $this->profile->avatar_path ? Storage::url($this->profile->avatar_path) : null,
            'email' => $this->email,
            'phone' => $this->phone,
            'campus' => $membership ? new CampusResource($membership->campus) : null,
            'is_campus_verified' => $membership?->verified_at !== null,
            'needs_onboarding' => $this->needsOnboarding(),
            'profile' => [
                'bio' => $this->profile->bio,
                'interests' => $this->profile->interests ?? [],
                'visibility' => $this->profile->visibility,
                'allow_messages_from' => $this->profile->allow_messages_from,
            ],
        ];
    }
}
