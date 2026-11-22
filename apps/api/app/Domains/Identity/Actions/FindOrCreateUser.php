<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Campus\Actions\AttachCampusFromEmail;
use App\Domains\Identity\Enums\CodeChannel;
use App\Models\User;

/** Resolves the account for a verified email or phone, creating it on first sign-in. */
final class FindOrCreateUser
{
    public function __construct(private readonly AttachCampusFromEmail $attachCampus) {}

    /** @return array{0: User, 1: bool} the user and whether it was just created */
    public function __invoke(CodeChannel $channel, string $identifier, array $attributes = []): array
    {
        [$column, $verifiedColumn] = match ($channel) {
            CodeChannel::Email => ['email', 'email_verified_at'],
            CodeChannel::Phone => ['phone', 'phone_verified_at'],
            CodeChannel::Username => throw new \LogicException('Resolve a username to a DeliveryTarget first.'),
        };

        $user = User::firstOrNew([$column => $identifier]);
        $isNew = ! $user->exists;

        $user->fill($isNew ? $attributes : []);
        $user->forceFill([$verifiedColumn => $user->{$verifiedColumn} ?? now()])->save();

        if ($channel === CodeChannel::Email && ! $user->isCampusVerified()) {
            ($this->attachCampus)($user, $identifier);
        }

        return [$user, $isNew];
    }
}
