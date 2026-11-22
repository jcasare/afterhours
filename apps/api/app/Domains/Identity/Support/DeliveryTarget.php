<?php

namespace App\Domains\Identity\Support;

use App\Domains\Identity\Enums\CodeChannel;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Where a code is actually delivered: always an email address or a phone number. */
final readonly class DeliveryTarget
{
    public function __construct(public CodeChannel $channel, public string $address) {}

    public static function for(CodeChannel $channel, string $identifier): self
    {
        return $channel === CodeChannel::Username
            ? self::forUsername($identifier)
            : new self($channel, $identifier);
    }

    private static function forUsername(string $username): self
    {
        $user = User::where('username', $username)->first();

        return match (true) {
            $user?->phone_verified_at !== null => new self(CodeChannel::Phone, $user->phone),
            $user?->email_verified_at !== null => new self(CodeChannel::Email, $user->email),
            default => throw ValidationException::withMessages(['identifier' => 'No account uses that username.']),
        };
    }

    /** Key shared by every way of reaching this address, so a code requested by username verifies by username. */
    public function subject(): string
    {
        return "{$this->channel->value}:{$this->address}";
    }

    /** "+233 24•••••56" or "k•••@gmail.com" */
    public function masked(): string
    {
        if ($this->channel === CodeChannel::Phone) {
            return substr($this->address, 0, 6).str_repeat('•', max(0, strlen($this->address) - 8)).substr($this->address, -2);
        }

        [$local, $domain] = explode('@', $this->address, 2);

        return mb_substr($local, 0, 1).'•••@'.$domain;
    }
}
