<?php

use App\Domains\Identity\Contracts\GoogleTokenVerifier;
use App\Domains\Identity\Google\GoogleProfile;
use App\Models\User;
use Tests\Fakes\FakeGoogleVerifier;

function fakeGoogle(array $tokens): void
{
    app()->instance(GoogleTokenVerifier::class, new FakeGoogleVerifier($tokens));
}

function googleSignIn(string $token)
{
    return test()->postJson(route('v1.auth.google'), ['id_token' => $token, 'device_name' => 'iPhone']);
}

it('creates an account from a verified Google profile', function () {
    fakeGoogle(['tok' => new GoogleProfile('g-1', 'ama@gmail.com', true, 'Ama Owusu')]);

    googleSignIn('tok')
        ->assertCreated()
        ->assertJsonPath('data.user.email', 'ama@gmail.com')
        ->assertJsonPath('data.user.display_name', 'Ama Owusu');

    expect(User::sole()->identities()->sole()->provider_user_id)->toBe('g-1');
});

it('links Google to an existing account with the same verified email', function () {
    $user = User::factory()->create(['email' => 'kofi@gmail.com']);
    fakeGoogle(['tok' => new GoogleProfile('g-2', 'kofi@gmail.com', true, 'Kofi')]);

    googleSignIn('tok')->assertOk()->assertJsonPath('data.user.id', $user->id);
    googleSignIn('tok')->assertOk()->assertJsonPath('data.user.id', $user->id);

    expect(User::count())->toBe(1)->and($user->identities()->count())->toBe(1);
});

it('verifies the campus for a campus Google account', function () {
    knust();
    fakeGoogle(['tok' => new GoogleProfile('g-3', 'yaw@st.knust.edu.gh', true, 'Yaw')]);

    googleSignIn('tok')->assertCreated()->assertJsonPath('data.user.is_campus_verified', true);
});

it('rejects Google profiles without a verified email', function () {
    fakeGoogle(['tok' => new GoogleProfile('g-4', 'x@gmail.com', false, null)]);

    googleSignIn('tok')->assertUnprocessable()->assertJsonValidationErrors('id_token');
    expect(User::count())->toBe(0);
});

it('rejects invalid tokens', function () {
    fakeGoogle([]);

    googleSignIn('forged')->assertUnprocessable()->assertJsonValidationErrors('id_token');
});
