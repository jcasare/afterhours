<?php

use App\Models\User;

it('requires authentication', function () {
    $this->getJson(route('v1.me.show'))->assertUnauthorized()->assertJsonStructure(['message']);
});

it('completes onboarding fields and normalises the username', function () {
    $user = User::factory()->withoutProfileSetup()->create();

    $this->actingAs($user)
        ->patchJson(route('v1.me.update'), [
            'username' => 'Kwame.After',
            'display_name' => 'Kwame',
            'interests' => ['technology', 'music'],
            'visibility' => 'campus',
        ])
        ->assertOk()
        ->assertJsonPath('data.username', 'kwame.after')
        ->assertJsonPath('data.profile.interests', ['technology', 'music']);
});

it('rejects taken, reserved and malformed usernames', function (string $username) {
    User::factory()->create(['username' => 'taken.name']);

    $this->actingAs(User::factory()->create())
        ->patchJson(route('v1.me.update'), ['username' => $username])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('username');
})->with(['taken.name', 'admin', 'ab', '.dot', 'two..dots', 'has space', 'afterhours']);

it('rejects unknown interests', function () {
    $this->actingAs(User::factory()->create())
        ->patchJson(route('v1.me.update'), ['interests' => ['knitting']])
        ->assertJsonValidationErrors('interests.0');
});

it('reports username availability', function () {
    User::factory()->create(['username' => 'ama_24']);

    $this->getJson(route('v1.usernames.show', 'AMA_24'))->assertJsonPath('data.available', false);
    $this->getJson(route('v1.usernames.show', 'ama_25'))->assertJsonPath('data.available', true);
    $this->getJson(route('v1.usernames.show', 'admin'))
        ->assertJsonPath('data.available', false)
        ->assertJsonPath('data.reason', 'That username is reserved.');
});

it('suggests available handles based on the name', function () {
    User::factory()->create(['username' => 'kwame']);

    $suggestions = $this->getJson(route('v1.usernames.suggestions', ['seed' => 'Kwame Mensah']))
        ->assertOk()
        ->json('data');

    expect($suggestions)->not->toBeEmpty()
        ->not->toContain('kwame')
        ->each->toMatch('/^[a-z0-9._]{3,30}$/');
    expect(collect($suggestions)->filter(fn ($s) => str_contains($s, 'kwame')))->not->toBeEmpty();
});
