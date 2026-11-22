<?php

namespace App\Domains\Identity\Sms;

use App\Domains\Identity\Contracts\SmsSender;
use Illuminate\Support\Facades\Log;

/** Local and test driver. Swap for a Ghanaian SMS gateway in production. */
final class LogSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        Log::info('SMS', ['to' => $to, 'message' => $message]);
    }
}
