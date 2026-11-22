<?php

namespace App\Domains\Safety\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Block
{
    /** Blocking also removes follows in both directions. */
    public function __invoke(User $blocker, User $blocked): void
    {
        if ($blocker->is($blocked)) {
            throw ValidationException::withMessages(['username' => 'You cannot block yourself.']);
        }

        DB::transaction(function () use ($blocker, $blocked) {
            $blocker->blocking()->syncWithoutDetaching([$blocked->id]);
            $blocker->following()->detach($blocked->id);
            $blocked->following()->detach($blocker->id);
        });
    }
}
