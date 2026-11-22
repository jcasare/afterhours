<?php

namespace App\Domains\Campus\Actions;

use App\Domains\Campus\Models\CampusMembership;
use App\Domains\Identity\Enums\CodePurpose;
use App\Domains\Identity\OneTimeCodes;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class ConfirmCampusEmail
{
    public function __construct(
        private readonly OneTimeCodes $codes,
        private readonly AttachCampusFromEmail $attach,
    ) {}

    public function __invoke(User $user, string $email, string $code): CampusMembership
    {
        if (! $this->codes->verify(CodePurpose::CampusEmail, "{$user->id}:{$email}", $code)) {
            throw ValidationException::withMessages(['code' => 'That code is wrong or has expired.']);
        }

        return ($this->attach)($user, $email)
            ?? throw ValidationException::withMessages(['email' => 'That campus email can no longer be linked.']);
    }
}
