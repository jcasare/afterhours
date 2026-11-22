<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Contracts\GoogleTokenVerifier;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\IdentityProvider;
use App\Domains\Identity\Exceptions\InvalidGoogleToken;
use App\Domains\Identity\Models\UserIdentity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SignInWithGoogle
{
    public function __construct(
        private readonly GoogleTokenVerifier $verifier,
        private readonly FindOrCreateUser $findOrCreate,
    ) {}

    /** @return array{0: User, 1: bool} */
    public function __invoke(string $idToken): array
    {
        $profile = $this->verifier->verify($idToken);

        $linked = UserIdentity::where('provider', IdentityProvider::Google)
            ->where('provider_user_id', $profile->subject)
            ->first();

        if ($linked) {
            return [$linked->user, false];
        }

        // Only a Google-verified email may link to or create an account by email.
        if (! $profile->email || ! $profile->emailVerified) {
            throw InvalidGoogleToken::make();
        }

        return DB::transaction(function () use ($profile) {
            [$user, $isNew] = ($this->findOrCreate)(CodeChannel::Email, $profile->email, [
                'display_name' => $profile->name ? mb_substr($profile->name, 0, 60) : null,
            ]);

            $user->identities()->create([
                'provider' => IdentityProvider::Google,
                'provider_user_id' => $profile->subject,
                'email' => $profile->email,
            ]);

            return [$user, $isNew];
        });
    }
}
