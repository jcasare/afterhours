<?php

use App\Domains\Identity\Models\UserDevice;
use App\Domains\Notifications\Enums\ActivityType;
use App\Domains\Notifications\Jobs\SendActivityPush;
use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Notifications\Push\PushPolicy;
use Illuminate\Support\Facades\Http;

function deviceFor($user, ?string $token = 'ExponentPushToken[abc]')
{
    $device = $user->devices()->create(['device_hash' => str()->random(40), 'name' => 'Tecno Spark']);
    $device->forceFill(['push_token' => $token, 'platform' => 'android'])->save();

    return $device;
}

it('respects per-type switches and quiet hours', function () {
    $user = student();
    $policy = app(PushPolicy::class);

    $user->notificationPreferences()->create(['push_follows' => false]);
    expect($policy->allows($user->refresh(), ActivityType::Follow, 'follow'))->toBeFalse();

    $this->travelTo(now('Africa/Accra')->setTime(23, 30));
    expect($policy->allows($user, ActivityType::Reaction, 'a'))->toBeFalse();

    $this->travelTo(now('Africa/Accra')->setTime(12, 0));
    expect($policy->allows($user, ActivityType::Reaction, 'b'))->toBeTrue()
        ->and($policy->allows($user, ActivityType::Reaction, 'b'))->toBeFalse(); // collapsed
});

it('caps pushes per day', function () {
    $this->travelTo(now('Africa/Accra')->setTime(12, 0));
    $user = student();
    $policy = app(PushPolicy::class);

    $allowed = collect(range(1, 25))->filter(fn ($i) => $policy->allows($user, ActivityType::Reaction, "g{$i}"))->count();

    expect($allowed)->toBe(20);
});

it('sends to every device with a token and forgets unregistered tokens', function () {
    $user = student();
    $live = deviceFor($user, 'ExponentPushToken[live]');
    $dead = deviceFor($user, 'ExponentPushToken[dead]');
    $actor = student();
    $item = ActivityItem::forceCreate([
        'user_id' => $user->id, 'type' => ActivityType::Follow, 'group_key' => 'follow',
        'actor_ids' => [$actor->id], 'actors_count' => 1,
    ]);

    // Expo answers one ticket per message, in order. Fail whichever message carries the dead token.
    Http::fake(['exp.host/*' => fn ($request) => Http::response(['data' => collect($request->data())->map(
        fn ($m) => $m['to'] === 'ExponentPushToken[dead]'
            ? ['status' => 'error', 'details' => ['error' => 'DeviceNotRegistered']]
            : ['status' => 'ok', 'id' => '1'],
    )->all()])]);

    (new SendActivityPush($item->id))->handle(app(App\Domains\Notifications\Push\ExpoPush::class));

    Http::assertSent(fn ($r) => count($r->data()) === 2
        && $r[0]['body'] === "{$actor->display_name} started following you"
        && $r[0]['data']['url'] === "/u/{$actor->username}"
        && $r[0]['badge'] === 1);
    expect($live->refresh()->push_token)->toBe('ExponentPushToken[live]')
        ->and($dead->refresh()->push_token)->toBeNull();
});

it('registers push tokens against the signed-in device and moves them between accounts', function () {
    $first = student();
    $second = student();
    $device = deviceFor($first);

    $token = $second->createToken('phone');
    $own = deviceFor($second, null);
    $token->accessToken->forceFill(['user_device_id' => $own->id])->save();

    $this->withToken($token->plainTextToken)->putJson(route('v1.me.push-token.update'), ['token' => 'ExponentPushToken[abc]', 'platform' => 'android'])
        ->assertNoContent();

    expect($own->refresh()->push_token)->toBe('ExponentPushToken[abc]')->and($device->refresh()->push_token)->toBeNull();

    $this->actingAs(student())->putJson(route('v1.me.push-token.update'), ['token' => 'ExponentPushToken[x]', 'platform' => 'ios'])
        ->assertStatus(422);
    $this->withToken($token->plainTextToken)->putJson(route('v1.me.push-token.update'), ['token' => 'not-a-token', 'platform' => 'ios'])
        ->assertJsonValidationErrors('token');
});

it('saves notification settings', function () {
    $user = student();

    $this->actingAs($user)->patchJson(route('v1.me.notification-settings.update'), ['push_reactions' => false, 'quiet_start' => 23])
        ->assertOk()
        ->assertJsonPath('data.push_reactions', false)
        ->assertJsonPath('data.quiet_start', 23)
        ->assertJsonPath('data.push_follows', true);
});

it('only sends an authorization header when an Expo access token is configured', function () {
    Http::fake(['exp.host/*' => Http::response(['data' => [['status' => 'ok']]])]);

    config(['services.expo.access_token' => null]);
    app(App\Domains\Notifications\Push\ExpoPush::class)->send([['to' => 'ExponentPushToken[a]', 'body' => 'hi']]);
    Http::assertSent(fn ($r) => ! $r->hasHeader('Authorization'));

    config(['services.expo.access_token' => 'secret']);
    app(App\Domains\Notifications\Push\ExpoPush::class)->send([['to' => 'ExponentPushToken[a]', 'body' => 'hi']]);
    Http::assertSent(fn ($r) => ($r->header('Authorization')[0] ?? null) === 'Bearer secret');
});
