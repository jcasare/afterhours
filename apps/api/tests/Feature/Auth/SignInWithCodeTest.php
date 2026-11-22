<?php

use App\Domains\Identity\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

function requestCode(string $channel, string $identifier)
{
    return test()->postJson(route('v1.auth.code'), compact('channel', 'identifier'));
}

function verifyCode(string $channel, string $identifier, string $code)
{
    return test()->postJson(route('v1.auth.code.verify'), [
        'channel' => $channel,
        'identifier' => $identifier,
        'code' => $code,
        'device_name' => 'Pixel 8',
    ]);
}

it('creates an account from an emailed code and returns a working token', function () {
    requestCode('email', 'Ama@Example.com')->assertAccepted();

    $response = verifyCode('email', 'ama@example.com', emailedCode('ama@example.com'))
        ->assertCreated()
        ->assertJsonPath('data.is_new', true)
        ->assertJsonPath('data.user.email', 'ama@example.com')
        ->assertJsonPath('data.user.needs_onboarding', true)
        ->assertJsonPath('data.user.is_campus_verified', false);

    $this->withToken($response->json('data.token'))
        ->getJson(route('v1.me.show'))
        ->assertOk()
        ->assertJsonPath('data.email', 'ama@example.com');
});

it('verifies the campus automatically when the sign-in email is on a campus domain', function () {
    $campus = knust();

    requestCode('email', 'kofi@st.knust.edu.gh');
    verifyCode('email', 'kofi@st.knust.edu.gh', emailedCode('kofi@st.knust.edu.gh'))
        ->assertCreated()
        ->assertJsonPath('data.user.campus.id', $campus->id)
        ->assertJsonPath('data.user.is_campus_verified', true);
});

it('signs in by phone, normalising local Ghanaian numbers', function () {
    $sms = fakeSms();

    requestCode('phone', '024 412 3456')->assertAccepted();
    $code = $sms->lastCodeTo('+233244123456');

    verifyCode('phone', '0244123456', $code)
        ->assertCreated()
        ->assertJsonPath('data.user.phone', '+233244123456');

    expect(User::sole()->phone_verified_at)->not->toBeNull();
});

it('returns the existing account on later sign-ins', function () {
    $user = User::factory()->create(['email' => 'esi@example.com']);

    requestCode('email', 'esi@example.com');
    verifyCode('email', 'esi@example.com', emailedCode('esi@example.com'))
        ->assertOk()
        ->assertJsonPath('data.is_new', false)
        ->assertJsonPath('data.user.id', $user->id);

    expect(User::count())->toBe(1);
});

it('signs in by username and sends the code to the account phone', function () {
    $sms = fakeSms();
    User::factory()->create(['username' => 'kwame.after', 'phone' => '+233244123456', 'phone_verified_at' => now()]);

    requestCode('username', '@Kwame.After')
        ->assertAccepted()
        ->assertJsonPath('data.sent_to', '+23324•••••56');

    verifyCode('username', 'kwame.after', $sms->lastCodeTo('+233244123456'))
        ->assertOk()
        ->assertJsonPath('data.user.username', 'kwame.after');
});

it('falls back to email for username sign-in when there is no phone', function () {
    User::factory()->create(['username' => 'ama_24', 'email' => 'ama@example.com']);

    requestCode('username', 'ama_24')->assertAccepted()->assertJsonPath('data.sent_to', 'a•••@example.com');
    verifyCode('username', 'ama_24', emailedCode('ama@example.com'))->assertOk();
});

it('rejects unknown usernames', function () {
    requestCode('username', 'nobody.here')->assertUnprocessable()->assertJsonValidationErrors('identifier');
});

it('rejects a wrong code and burns the code after five misses', function () {
    requestCode('email', 'yaw@example.com');
    $code = emailedCode('yaw@example.com');
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $_) {
        verifyCode('email', 'yaw@example.com', $wrong)->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    verifyCode('email', 'yaw@example.com', $code)->assertUnprocessable();
});

it('enforces a cooldown between codes to the same address', function () {
    requestCode('email', 'abena@example.com')->assertAccepted();
    requestCode('email', 'abena@example.com')->assertTooManyRequests();
});

it('validates the identifier for each channel', function (string $channel, string $identifier) {
    requestCode($channel, $identifier)->assertUnprocessable()->assertJsonValidationErrors('identifier');
})->with([
    'bad email' => ['email', 'not-an-email'],
    'bad phone' => ['phone', '12345'],
    'bad username' => ['username', 'x!'],
]);

it('refuses suspended accounts', function () {
    $user = User::factory()->create(['email' => 'banned@example.com']);
    $user->forceFill(['status' => UserStatus::Suspended])->save();

    requestCode('email', 'banned@example.com');
    verifyCode('email', 'banned@example.com', emailedCode('banned@example.com'))->assertForbidden();
});

it('revokes the token on logout', function () {
    $token = User::factory()->create()->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson(route('v1.auth.logout'))->assertNoContent();

    expect(Laravel\Sanctum\PersonalAccessToken::count())->toBe(0);
});

it('reveals codes only in local development with the flag on', function () {
    config(['auth.expose_codes' => true]);
    requestCode('email', 'a@example.com')->assertJsonPath('data.dev_code', null);

    app()->detectEnvironment(fn () => 'local');
    $code = requestCode('email', 'b@example.com')->json('data.dev_code');
    expect($code)->toBe(emailedCode('b@example.com'));

    config(['auth.expose_codes' => false]);
    requestCode('email', 'c@example.com')->assertJsonPath('data.dev_code', null);
});
