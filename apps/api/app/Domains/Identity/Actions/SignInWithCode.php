<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\CodePurpose;
use App\Domains\Identity\OneTimeCodes;
use App\Domains\Identity\Support\DeliveryTarget;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class SignInWithCode
{
    public function __construct(
        private readonly OneTimeCodes $codes,
        private readonly FindOrCreateUser $findOrCreate,
    ) {}

    /** @return array{0: User, 1: bool, 2: CodeChannel} user, whether new, and the channel the code actually went to */
    public function __invoke(CodeChannel $channel, string $identifier, string $code): array
    {
        $target = DeliveryTarget::for($channel, $identifier);

        if (! $this->codes->verify(CodePurpose::SignIn, $target->subject(), $code)) {
            throw ValidationException::withMessages(['code' => 'That code is wrong or has expired.']);
        }

        [$user, $isNew] = ($this->findOrCreate)($target->channel, $target->address);

        return [$user, $isNew, $target->channel];
    }
}
