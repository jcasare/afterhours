<?php

namespace App\Domains\Campus\Actions;

use App\Domains\Campus\Models\Campus;
use App\Domains\Campus\Models\CampusMembership;
use App\Domains\Identity\CodeDispatcher;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\CodePurpose;
use App\Domains\Identity\OneTimeCodes;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class RequestCampusEmailCode
{
    public function __construct(
        private readonly OneTimeCodes $codes,
        private readonly CodeDispatcher $dispatcher,
    ) {}

    public function __invoke(User $user, string $email): Campus
    {
        $campus = Campus::forEmail($email)
            ?? throw ValidationException::withMessages(['email' => 'Use the email address your university gave you.']);

        $taken = CampusMembership::where('campus_email', $email)->where('user_id', '!=', $user->id)->exists();
        if ($taken) {
            throw ValidationException::withMessages(['email' => 'That campus email is already linked to another account.']);
        }

        $code = $this->codes->issue(CodePurpose::CampusEmail, "{$user->id}:{$email}");
        $this->dispatcher->send(CodeChannel::Email, $email, $code);

        return $campus;
    }
}
