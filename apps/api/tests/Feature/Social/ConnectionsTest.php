<?php

use App\Domains\Campus\Models\Campus;

it('lists followers newest first with viewer flags', function () {
    $viewer = student();
    $target = student();
    [$a, $b] = [student(), student()];

    $a->following()->attach($target, ['created_at' => now()->subDay()]);
    $b->following()->attach($target, ['created_at' => now()]);
    $viewer->following()->attach($a);
    $a->following()->attach($viewer);

    $this->actingAs($viewer)->getJson(route('v1.users.followers', $target->username))
        ->assertOk()
        ->assertJsonPath('data.0.id', $b->id)
        ->assertJsonPath('data.1.id', $a->id)
        ->assertJsonPath('data.1.viewer.is_following', true)
        ->assertJsonPath('data.1.viewer.follows_you', true);
});

it('searches lists by username or name, case-insensitively', function () {
    $target = student();
    $kwame = App\Models\User::factory()->onCampus(Campus::first())->create(['username' => 'kwame.after', 'display_name' => 'Kwame']);
    $ama = App\Models\User::factory()->onCampus(Campus::first())->create(['username' => 'ama_24', 'display_name' => 'Ama Owusu']);
    $target->following()->attach([$kwame->id, $ama->id]);

    $this->actingAs(student())->getJson(route('v1.users.following', [$target->username, 'q' => 'OWU']))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.username', 'ama_24');
});

it('marks mutual follows as friends and shows follows-you on profiles', function () {
    $viewer = student();
    $other = student();
    $other->following()->attach($viewer);

    $this->actingAs($viewer)->getJson(route('v1.users.show', $other->username))
        ->assertJsonPath('data.viewer.follows_you', true)
        ->assertJsonPath('data.viewer.is_friend', false);

    $viewer->following()->attach($other);

    $this->actingAs($viewer)->getJson(route('v1.users.show', $other->username))
        ->assertJsonPath('data.viewer.is_friend', true);
});

it('restricts profiles to the audience their owner chose', function () {
    $owner = student();
    $owner->profile->update(['bio' => 'Final year, CS', 'visibility' => 'followers']);
    $stranger = student();
    $follower = student();
    $follower->following()->attach($owner);

    $this->actingAs($stranger)->getJson(route('v1.users.show', $owner->username))
        ->assertJsonPath('data.is_restricted', true)
        ->assertJsonPath('data.bio', null);
    $this->actingAs($stranger)->getJson(route('v1.users.followers', $owner->username))->assertForbidden();

    $this->actingAs($follower)->getJson(route('v1.users.show', $owner->username))
        ->assertJsonPath('data.is_restricted', false)
        ->assertJsonPath('data.bio', 'Final year, CS');
});

it('keeps campus-only profiles within the campus', function () {
    $owner = student();
    $owner->profile->update(['bio' => 'Hi', 'visibility' => 'campus']);
    $elsewhere = student(Campus::factory()->create());

    $this->actingAs(student())->getJson(route('v1.users.show', $owner->username))->assertJsonPath('data.bio', 'Hi');
    $this->actingAs($elsewhere)->getJson(route('v1.users.show', $owner->username))->assertJsonPath('data.is_restricted', true);
});

it('leaves blocked accounts out of lists', function () {
    $viewer = student();
    $target = student();
    $troll = student();
    $troll->following()->attach($target);
    $viewer->blocking()->attach($troll);

    $this->actingAs($viewer)->getJson(route('v1.users.followers', $target->username))->assertJsonCount(0, 'data');
});
