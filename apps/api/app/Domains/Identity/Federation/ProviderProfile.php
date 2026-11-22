<?php

namespace App\Domains\Identity\Federation;

final readonly class ProviderProfile
{
    public function __construct(
        public string $subject,
        public ?string $email,
        public bool $emailVerified,
        public ?string $name,
    ) {}
}
