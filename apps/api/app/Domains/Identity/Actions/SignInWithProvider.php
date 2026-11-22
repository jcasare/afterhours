<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Contracts\ProviderTokenVerifier;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\IdentityProvider;
use App\Domains\Identity\Exceptions\InvalidProviderToken;
use App\Domains\Identity\Models\UserIdentity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SignInWithProvider
{
    public function __construct(
        private readonly ProviderTokenVerifier $verifier,
        private readonly FindOrCreateUser $findOrCreate,
    ) {}

    /**
     * @param  string|null  $fullName  Apple shares the name only on first sign-in, via the client.
     * @return array{0: User, 1: bool}
     */
    public function __invoke(IdentityProvider $provider, string $idToken, ?string $nonce = null, ?string $fullName = null): array
    {
        $profile = $this->verifier->verify($provider, $idToken, $nonce);

        $linked = UserIdentity::where('provider', $provider)->where('provider_user_id', $profile->subject)->first();
        if ($linked) {
            return [$linked->user, false];
        }

        // Only a provider-verified email may link to or create an account by email.
        if (! $profile->email || ! $profile->emailVerified) {
            throw InvalidProviderToken::make($provider);
        }

        $name = $profile->name ?? $fullName;

        return DB::transaction(function () use ($provider, $profile, $name) {
            [$user, $isNew] = ($this->findOrCreate)(CodeChannel::Email, $profile->email, [
                'display_name' => $name ? mb_substr(trim($name), 0, 60) : null,
            ]);

            $user->identities()->create([
                'provider' => $provider,
                'provider_user_id' => $profile->subject,
                'email' => $profile->email,
            ]);

            return [$user, $isNew];
        });
    }
}
