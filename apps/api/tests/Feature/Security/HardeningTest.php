<?php

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Social\Models\Post;
use Illuminate\Support\Facades\Notification;

it('cuts off suspended accounts on their next request and hides their content', function () {
    $user = student();
    $token = $user->createToken('phone')->plainTextToken;
    $post = Post::factory()->by($user)->create();
    $viewer = student();

    $user->forceFill(['status' => UserStatus::Suspended])->save();

    $this->withToken($token)->getJson(route('v1.me.show'))->assertForbidden();
    expect($user->tokens()->count())->toBe(0);

    $this->actingAs($viewer)->getJson(route('v1.feed', ['tab' => 'campus']))->assertJsonCount(0, 'data');
    $this->actingAs($viewer)->getJson(route('v1.posts.show', $post))->assertNotFound();
    $this->actingAs($viewer)->getJson(route('v1.users.show', $user->username))->assertNotFound();
});

it('only texts allowed countries', function () {
    fakeSms();

    $this->postJson(route('v1.auth.code'), ['channel' => 'phone', 'identifier' => '+44 7911 123456'])
        ->assertJsonValidationErrors(['identifier' => 'Enter a valid Ghana phone number.']);
});

it('shares one rate limit across spellings of the same number', function () {
    fakeSms();
    Notification::fake();

    foreach (['024 412 3456', '+233244123456', '0244123456', '+233 24 412 3456', '024-412-3456', '233244123456'] as $i => $spelling) {
        $this->travel(61)->seconds(); // past the per-code cooldown
        $this->postJson(route('v1.auth.code'), ['channel' => 'phone', 'identifier' => $spelling])->assertAccepted();
    }

    $this->travel(61)->seconds();
    $this->postJson(route('v1.auth.code'), ['channel' => 'phone', 'identifier' => '0244 123 456'])->assertTooManyRequests();
});

it('refuses to boot production with unsafe settings', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => true, 'services.sms.driver' => 'log']);

    expect(fn () => (new App\Providers\AppServiceProvider(app()))->boot())
        ->toThrow(RuntimeException::class, 'APP_DEBUG must be false; SMS_DRIVER=log writes sign-in codes to logs');
});

it('sends baseline security headers and no-store on API responses', function () {
    $this->getJson(route('v1.meta'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('limits browser origins that may call the API', function () {
    $this->withHeaders(['Origin' => 'https://evil.example', 'Access-Control-Request-Method' => 'GET'])
        ->options(route('v1.meta'))
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
});
