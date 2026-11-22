<?php

namespace App\Domains\Identity\Google;

final readonly class GoogleProfile
{
    public function __construct(
        public string $subject,
        public ?string $email,
        public bool $emailVerified,
        public ?string $name,
    ) {}
}
