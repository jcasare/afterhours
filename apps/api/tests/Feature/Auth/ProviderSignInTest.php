<?php

use App\Domains\Identity\Contracts\ProviderTokenVerifier;
use App\Domains\Identity\Federation\ProviderProfile;
use App\Models\User;
use Tests\Fakes\FakeProviderVerifier;

function fakeProviders(array $tokens): void
{
    app()->instance(ProviderTokenVerifier::class, new FakeProviderVerifier($tokens));
}

function providerSignIn(string $provider, string $token, array $extra = [])
{
    return test()->postJson(route('v1.auth.provider', $provider), ['id_token' => $token, 'device_name' => 'iPhone', ...$extra]);
}

it('creates an account from a verified Google profile', function () {
    fakeProviders(['google:tok' => new ProviderProfile('g-1', 'ama@gmail.com', true, 'Ama Owusu')]);

    providerSignIn('google', 'tok')
        ->assertCreated()
        ->assertJsonPath('data.user.email', 'ama@gmail.com')
        ->assertJsonPath('data.user.display_name', 'Ama Owusu');

    expect(User::sole()->identities()->sole()->provider_user_id)->toBe('g-1');
});

it('creates an account from Apple, taking the name from the client on first sign-in', function () {
    fakeProviders(['apple:tok' => new ProviderProfile('a-1', 'x7f@privaterelay.appleid.com', true, null)]);

    providerSignIn('apple', 'tok', ['full_name' => 'Kofi Boateng', 'nonce' => 'raw'])
        ->assertCreated()
        ->assertJsonPath('data.user.display_name', 'Kofi Boateng');
});

it('links a provider to an existing account with the same verified email', function () {
    $user = User::factory()->create(['email' => 'kofi@gmail.com']);
    fakeProviders([
        'google:g' => new ProviderProfile('g-2', 'kofi@gmail.com', true, 'Kofi'),
        'apple:a' => new ProviderProfile('a-2', 'kofi@gmail.com', true, null),
    ]);

    providerSignIn('google', 'g')->assertOk()->assertJsonPath('data.user.id', $user->id);
    providerSignIn('apple', 'a')->assertOk()->assertJsonPath('data.user.id', $user->id);
    providerSignIn('google', 'g')->assertOk()->assertJsonPath('data.user.id', $user->id);

    expect(User::count())->toBe(1)->and($user->identities()->count())->toBe(2);
});

it('verifies the campus for a campus Google account', function () {
    knust();
    fakeProviders(['google:tok' => new ProviderProfile('g-3', 'yaw@st.knust.edu.gh', true, 'Yaw')]);

    providerSignIn('google', 'tok')->assertCreated()->assertJsonPath('data.user.is_campus_verified', true);
});

it('rejects profiles without a verified email', function () {
    fakeProviders(['google:tok' => new ProviderProfile('g-4', 'x@gmail.com', false, null)]);

    providerSignIn('google', 'tok')->assertUnprocessable()->assertJsonValidationErrors('id_token');
    expect(User::count())->toBe(0);
});

it('rejects invalid tokens and unknown providers', function () {
    fakeProviders([]);

    providerSignIn('apple', 'forged')->assertUnprocessable()->assertJsonValidationErrors('id_token');
    providerSignIn('facebook', 'x')->assertNotFound();
});
