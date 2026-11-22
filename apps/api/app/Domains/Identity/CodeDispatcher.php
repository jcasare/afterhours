<?php

namespace App\Domains\Identity;

use App\Domains\Identity\Contracts\SmsSender;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Notifications\OneTimeCodeNotification;
use Illuminate\Support\Facades\Notification;

final class CodeDispatcher
{
    public function __construct(private readonly SmsSender $sms) {}

    public function send(CodeChannel $channel, string $to, string $code): void
    {
        match ($channel) {
            CodeChannel::Email => Notification::route('mail', $to)->notify(new OneTimeCodeNotification($code)),
            CodeChannel::Phone => $this->sms->send($to, sprintf(
                '%s is your %s code. It expires in 10 minutes.', $code, config('app.name'),
            )),
            CodeChannel::Username => throw new \LogicException('Resolve a username to a DeliveryTarget first.'),
        };
    }
}
