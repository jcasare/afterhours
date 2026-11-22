<?php

namespace App\Domains\Clubs\Policies;

use App\Domains\Clubs\Enums\ClubRole;
use App\Domains\Clubs\Enums\ClubStatus;
use App\Domains\Clubs\Models\Club;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ClubPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_staff ? true : null;
    }

    /** Live clubs on your campus; pending and rejected ones only to the founder. Hidden clubs look missing. */
    public function view(User $user, Club $club): Response
    {
        $visible = match ($club->status) {
            ClubStatus::Approved => $club->campus_id === $user->primaryMembership?->campus_id || $club->roleOf($user) !== null,
            ClubStatus::Pending, ClubStatus::Rejected => $club->created_by === $user->id,
            ClubStatus::Suspended => false,
        };

        return $visible ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user): Response
    {
        return $user->isCampusVerified()
            ? Response::allow()
            : Response::deny('Verify your campus email to start a club.');
    }

    public function update(User $user, Club $club): bool
    {
        return $club->status !== ClubStatus::Suspended && (bool) $club->roleOf($user)?->atLeast(ClubRole::Admin);
    }

    /** Approve requests, remove members and posts. */
    public function moderate(User $user, Club $club): bool
    {
        return $club->isLive() && (bool) $club->roleOf($user)?->atLeast(ClubRole::Moderator);
    }

    public function manageRoles(User $user, Club $club): bool
    {
        return $club->isLive() && (bool) $club->roleOf($user)?->atLeast(ClubRole::Admin);
    }

    public function post(User $user, Club $club): Response
    {
        return $club->isLive() && $club->roleOf($user) !== null
            ? Response::allow()
            : Response::deny('Join the club to post here.');
    }
}
