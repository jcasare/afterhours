<?php

use App\Domains\Safety\Models\Report;
use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Models\InteractionEvent;
use App\Domains\Social\Models\Post;

it('follows and unfollows, never yourself', function () {
    $viewer = student();
    $other = student();

    $this->actingAs($viewer)->putJson(route('v1.users.follow', $other->username))->assertNoContent();
    $this->actingAs($viewer)->getJson(route('v1.users.show', $other->username))
        ->assertJsonPath('data.viewer.is_following', true)
        ->assertJsonPath('data.counts.followers', 1);

    $this->actingAs($viewer)->deleteJson(route('v1.users.unfollow', $other->username))->assertNoContent();
    $this->actingAs($viewer)->putJson(route('v1.users.follow', $viewer->username))->assertJsonValidationErrors('username');
});

it('blocking removes follows and hides the blocker from the blocked user', function () {
    $viewer = student();
    $other = student();
    $viewer->following()->attach($other);
    $other->following()->attach($viewer);

    $this->actingAs($viewer)->putJson(route('v1.users.block', $other->username))->assertNoContent();

    expect($viewer->following()->count())->toBe(0)->and($other->following()->count())->toBe(0);
    $this->actingAs($other)->getJson(route('v1.users.show', $viewer->username))->assertNotFound();
    $this->actingAs($viewer)->getJson(route('v1.users.show', $other->username))->assertJsonPath('data.viewer.is_blocked', true);
    $this->actingAs($other)->putJson(route('v1.users.follow', $viewer->username))->assertJsonValidationErrors('username');
});

it('counts only posts the viewer can see on a profile', function () {
    $author = student();
    Post::factory()->by($author)->create();
    Post::factory()->by($author)->audience(PostAudience::Followers)->create();

    $this->actingAs(student())->getJson(route('v1.users.show', $author->username))->assertJsonPath('data.counts.posts', 1);
    $this->actingAs(student())->getJson(route('v1.users.posts', $author->username))->assertJsonCount(1, 'data');
});

it('files one report per person per subject and refuses unseen subjects', function () {
    $reporter = student();
    $post = Post::factory()->by(student())->create();
    $hidden = Post::factory()->by(student())->audience(PostAudience::Followers)->create();

    $report = fn ($id, $reason) => $this->actingAs($reporter)->postJson(route('v1.reports.store'), [
        'subject_type' => 'post', 'subject_id' => $id, 'reason' => $reason,
    ]);

    $report($post->id, 'spam')->assertCreated();
    $report($post->id, 'harassment')->assertCreated();
    $report($hidden->id, 'spam')->assertNotFound();

    expect(Report::sole())->reason->value->toBe('harassment')->subject_type->toBe('post');
});

it('records interaction batches and drops unknown posts', function () {
    $viewer = student();
    $post = Post::factory()->by(student())->create();

    $this->actingAs($viewer)->postJson(route('v1.interactions.store'), [
        'session_id' => 's1',
        'events' => [
            ['post_id' => $post->id, 'event' => 'impression', 'surface' => 'feed:campus', 'position' => 0],
            ['post_id' => '01JUNKUNKNOWNPOST0000000000', 'event' => 'impression'],
        ],
    ])->assertNoContent();

    expect(InteractionEvent::count())->toBe(1);

    $this->actingAs($viewer)->postJson(route('v1.interactions.store'), ['events' => [['post_id' => $post->id, 'event' => 'stare']]])
        ->assertJsonValidationErrors('events.0.event');
});
