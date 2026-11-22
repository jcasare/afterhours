<?php

use App\Models\User;

it('lets staff with two-factor set up into the admin panel', function () {
    $this->actingAs(User::factory()->staff()->withTwoFactor()->create())->get('/admin')->assertOk();
});

it('sends staff without two-factor to set it up first', function () {
    $this->actingAs(User::factory()->staff()->create())->get('/admin')->assertRedirectContains('multi-factor-authentication');
});

it('keeps students out of the admin panel', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('creates staff accounts from the console', function () {
    $this->artisan('staff:create', ['email' => 'ops@example.com', '--name' => 'Ops'])
        ->expectsQuestion('Password (min 12 characters)', 'a-long-secret-1')
        ->assertSuccessful();

    expect(User::where('email', 'ops@example.com')->sole())->is_staff->toBeTrue();
});
