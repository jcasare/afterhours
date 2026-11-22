<?php

use App\Models\User;

it('lets staff into the admin panel', function () {
    $this->actingAs(User::factory()->staff()->create())->get('/admin')->assertOk();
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
