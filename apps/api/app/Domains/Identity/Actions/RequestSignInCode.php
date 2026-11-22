<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\CodeDispatcher;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\CodePurpose;
use App\Domains\Identity\OneTimeCodes;
use App\Domains\Identity\Support\DeliveryTarget;

final class RequestSignInCode
{
    public function __construct(
        private readonly OneTimeCodes $codes,
        private readonly CodeDispatcher $dispatcher,
    ) {}

    /** For email and phone the response never reveals whether an account exists. */
    public function __invoke(CodeChannel $channel, string $identifier): DeliveryTarget
    {
        $target = DeliveryTarget::for($channel, $identifier);

        $code = $this->codes->issue(CodePurpose::SignIn, $target->subject());
        $this->dispatcher->send($target->channel, $target->address, $code);

        return $target;
    }
}
