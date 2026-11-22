<?php

namespace App\Domains\Campus\Actions;

use App\Domains\Campus\Models\Campus;
use App\Domains\Campus\Models\CampusMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** A verified address on a campus domain proves membership of that campus. */
final class AttachCampusFromEmail
{
    public function __invoke(User $user, string $verifiedEmail): ?CampusMembership
    {
        $campus = Campus::forEmail($verifiedEmail);

        if (! $campus) {
            return null;
        }

        $takenByOther = CampusMembership::where('campus_email', $verifiedEmail)
            ->where('user_id', '!=', $user->id)
            ->exists();

        if ($takenByOther) {
            return null;
        }

        return DB::transaction(function () use ($user, $campus, $verifiedEmail) {
            $user->campusMemberships()->where('campus_id', '!=', $campus->id)->update(['is_primary' => false]);

            return $user->campusMemberships()->updateOrCreate(
                ['campus_id' => $campus->id],
                ['campus_email' => $verifiedEmail, 'verified_at' => now(), 'is_primary' => true],
            );
        });
    }
}
