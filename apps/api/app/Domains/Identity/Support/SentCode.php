<?php

namespace App\Domains\Identity\Support;

final readonly class SentCode
{
    public function __construct(public DeliveryTarget $target, public string $code) {}

    /** The plain code for local development only, so the app can fill it in. Never outside local. */
    public function forDevelopment(): ?string
    {
        return app()->isLocal() && config('auth.expose_codes') ? $this->code : null;
    }
}
