<?php

namespace App\Domains\Campus\Actions;

use App\Domains\Campus\Models\Campus;
use App\Domains\Campus\Models\CampusMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Sets the student's primary campus. Unverified until a campus email is confirmed. */
final class SelectCampus
{
    public function __invoke(User $user, Campus $campus): CampusMembership
    {
        return DB::transaction(function () use ($user, $campus) {
            $user->campusMemberships()->where('campus_id', '!=', $campus->id)->update(['is_primary' => false]);

            $membership = $user->campusMemberships()->firstOrNew(['campus_id' => $campus->id]);
            $membership->is_primary = true;
            $membership->save();

            return $membership;
        });
    }
}
