<?php

use App\Domains\Campus\Models\Campus;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
});

it('lists only campuses open for sign-up', function () {
    knust();
    Campus::factory()->inactive()->create();

    $this->getJson(route('v1.campuses.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'knust');
});

it('selects a primary campus without verifying it', function () {
    $campus = knust();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->putJson(route('v1.me.campus.update'), ['campus_id' => $campus->id])
        ->assertOk()
        ->assertJsonPath('data.campus.id', $campus->id)
        ->assertJsonPath('data.is_campus_verified', false)
        ->assertJsonPath('data.needs_onboarding', false);
});

it('refuses inactive campuses', function () {
    $closed = Campus::factory()->inactive()->create();

    $this->actingAs(User::factory()->create())
        ->putJson(route('v1.me.campus.update'), ['campus_id' => $closed->id])
        ->assertJsonValidationErrors('campus_id');
});

it('verifies a campus through a campus email code', function () {
    $campus = knust();
    $user = User::factory()->onCampus($campus, verified: false)->create(['email' => 'ama@gmail.com']);

    $this->actingAs($user)
        ->postJson(route('v1.me.campus.email'), ['email' => 'Ama.Owusu@st.knust.edu.gh'])
        ->assertAccepted();

    $this->actingAs($user)
        ->postJson(route('v1.me.campus.email.verify'), [
            'email' => 'ama.owusu@st.knust.edu.gh',
            'code' => emailedCode('ama.owusu@st.knust.edu.gh'),
        ])
        ->assertOk()
        ->assertJsonPath('data.is_campus_verified', true);
});

it('rejects emails outside campus domains', function () {
    knust();

    $this->actingAs(User::factory()->create())
        ->postJson(route('v1.me.campus.email'), ['email' => 'ama@gmail.com'])
        ->assertJsonValidationErrors('email');
});

it('does not let two accounts claim the same campus email', function () {
    $campus = knust();
    $owner = User::factory()->create();
    $owner->campusMemberships()->create([
        'campus_id' => $campus->id, 'campus_email' => 'kofi@st.knust.edu.gh', 'verified_at' => now(),
    ]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('v1.me.campus.email'), ['email' => 'kofi@st.knust.edu.gh'])
        ->assertJsonValidationErrors('email');
});

it('does not accept a campus code issued to another account', function () {
    knust();
    $alice = User::factory()->create();
    $bob = User::factory()->create();

    $this->actingAs($alice)->postJson(route('v1.me.campus.email'), ['email' => 'x@st.knust.edu.gh']);
    $code = emailedCode('x@st.knust.edu.gh');

    $this->actingAs($bob)
        ->postJson(route('v1.me.campus.email.verify'), ['email' => 'x@st.knust.edu.gh', 'code' => $code])
        ->assertJsonValidationErrors('code');
});
