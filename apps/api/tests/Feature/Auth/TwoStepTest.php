<?php

use App\Domains\Identity\Notifications\NewSignInNotification;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->sms = fakeSms();
});

function twoStepUser(): User
{
    $user = User::factory()->create(['email' => 'ama@example.com', 'phone' => '+233244123456']);
    $user->forceFill(['phone_verified_at' => now(), 'two_step_enabled_at' => now()])->save();

    return $user;
}

function phoneSignIn(string $deviceId)
{
    test()->postJson(route('v1.auth.code'), ['channel' => 'phone', 'identifier' => '0244123456']);

    return test()->postJson(route('v1.auth.code.verify'), [
        'channel' => 'phone',
        'identifier' => '0244123456',
        'code' => test()->sms->lastCodeTo('+233244123456'),
        'device_name' => 'Tecno Spark',
        'device_id' => $deviceId,
    ]);
}

it('stops a SIM swap: a phone code alone is not enough on a new device', function () {
    twoStepUser();

    $response = phoneSignIn('device-new')
        ->assertStatus(202)
        ->assertJsonPath('data.two_step.sent_to', 'a•••@example.com')
        ->assertJsonMissingPath('data.token');

    $challenge = $response->json('data.two_step.challenge');

    $this->postJson(route('v1.auth.two-step'), ['challenge' => $challenge, 'code' => emailedCode('ama@example.com')])
        ->assertOk()
        ->assertJsonStructure(['data' => ['token', 'user']]);
});

it('skips the second step on a remembered device', function () {
    twoStepUser();
    $challenge = phoneSignIn('device-1')->json('data.two_step.challenge');
    $this->travel(61)->seconds();
    $this->postJson(route('v1.auth.two-step'), ['challenge' => $challenge, 'code' => emailedCode('ama@example.com'), 'remember_device' => true])->assertOk();

    $this->travel(61)->seconds();
    phoneSignIn('device-1')->assertOk()->assertJsonStructure(['data' => ['token']]);
});

it('accepts each backup code once', function () {
    $user = twoStepUser();
    [$code] = app(App\Domains\Identity\TwoStep::class)->generateBackupCodes($user);

    $challenge = phoneSignIn('d1')->json('data.two_step.challenge');
    $this->postJson(route('v1.auth.two-step'), ['challenge' => $challenge, 'backup_code' => strtoupper($code)])->assertOk();

    $this->travel(61)->seconds();
    $again = phoneSignIn('d2')->json('data.two_step.challenge');
    $this->postJson(route('v1.auth.two-step'), ['challenge' => $again, 'backup_code' => $code])->assertJsonValidationErrors('backup_code');
});

it('rejects expired or forged challenges', function () {
    $this->postJson(route('v1.auth.two-step'), ['challenge' => str_repeat('x', 48), 'code' => '123456'])
        ->assertJsonValidationErrors(['challenge' => 'This sign-in expired. Start again.']);
});

it('emails existing accounts about sign-ins from new devices', function () {
    $user = User::factory()->create(['email' => 'kofi@example.com']);

    $this->postJson(route('v1.auth.code'), ['channel' => 'email', 'identifier' => 'kofi@example.com']);
    $this->postJson(route('v1.auth.code.verify'), [
        'channel' => 'email', 'identifier' => 'kofi@example.com', 'code' => emailedCode('kofi@example.com'),
        'device_name' => 'iPhone 15', 'device_id' => 'abc',
    ])->assertOk();

    Notification::assertSentTo($user, NewSignInNotification::class, fn ($n) => $n->deviceName === 'iPhone 15');
});

it('needs both contacts to turn on, and returns backup codes once', function () {
    $user = student();

    $this->actingAs($user)->postJson(route('v1.me.two-step.enable'))->assertJsonValidationErrors('two_step');

    $this->actingAs($user)->postJson(route('v1.me.contacts.store'), ['channel' => 'phone', 'identifier' => '024 555 1234'])->assertAccepted();
    $this->actingAs($user)->postJson(route('v1.me.contacts.verify'), [
        'channel' => 'phone', 'identifier' => '0245551234', 'code' => $this->sms->lastCodeTo('+233245551234'),
    ])->assertOk()->assertJsonPath('data.security.has_phone', true);

    $this->actingAs($user)->postJson(route('v1.me.two-step.enable'))
        ->assertOk()
        ->assertJsonCount(10, 'data.backup_codes')
        ->assertJsonPath('data.user.security.two_step_enabled', true)
        ->assertJsonPath('data.user.security.backup_codes_remaining', 10);
});

it('refuses a contact already used by another account', function () {
    User::factory()->create(['phone' => '+233245551234']);

    $this->actingAs(student())->postJson(route('v1.me.contacts.store'), ['channel' => 'phone', 'identifier' => '0245551234'])
        ->assertJsonValidationErrors(['identifier' => 'That phone is already linked to another account.']);
});

it('needs a fresh code to turn off, and keeps contacts while it is on', function () {
    $user = twoStepUser();

    $this->actingAs($user)->deleteJson(route('v1.me.contacts.destroy', 'phone'))->assertJsonValidationErrors('channel');
    $this->actingAs($user)->deleteJson(route('v1.me.two-step.disable'), ['code' => '000000'])->assertJsonValidationErrors('code');

    $this->actingAs($user)->postJson(route('v1.me.two-step.disable-code'))->assertAccepted();
    $this->actingAs($user)->deleteJson(route('v1.me.two-step.disable'), ['code' => $this->sms->lastCodeTo('+233244123456')])
        ->assertOk()
        ->assertJsonPath('data.security.two_step_enabled', false);
});

it('lists devices and signs one out remotely', function () {
    $user = twoStepUser();
    $user->forceFill(['two_step_enabled_at' => null])->save();
    $token = phoneSignIn('phone-a')->json('data.token');

    $devices = $this->withToken($token)->getJson(route('v1.me.devices.index'))->assertOk()->assertJsonPath('data.0.is_current', true)->json('data');

    $this->withToken($token)->deleteJson(route('v1.me.devices.destroy', $devices[0]['id']))->assertNoContent();
    expect($user->tokens()->count())->toBe(0);
});
