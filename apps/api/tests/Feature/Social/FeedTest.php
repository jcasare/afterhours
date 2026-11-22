<?php

use App\Domains\Campus\Models\Campus;
use App\Domains\Social\Enums\ContentStatus;
use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Models\Post;

function feedIds($viewer, string $tab = 'campus'): array
{
    return test()->actingAs($viewer)->getJson(route('v1.feed', ['tab' => $tab]))->assertOk()->json('data.*.id');
}

it('shows campus posts newest first and keeps other campuses out', function () {
    $viewer = student();
    $older = Post::factory()->by(student())->create(['created_at' => now()->subHour()]);
    $newer = Post::factory()->by(student())->create();
    Post::factory()->by(student(Campus::factory()->create()))->create();

    expect(feedIds($viewer))->toBe([$newer->id, $older->id]);
});

it('shows followers-only posts to followers and the author only', function () {
    $author = student();
    $follower = student();
    $stranger = student();
    $follower->following()->attach($author);
    $post = Post::factory()->by($author)->audience(PostAudience::Followers)->create();

    expect(feedIds($follower))->toContain($post->id)
        ->and(feedIds($author))->toContain($post->id)
        ->and(feedIds($stranger))->not->toContain($post->id);
});

it('hides removed posts and posts across a block in both directions', function () {
    $viewer = student();
    $blocked = student();
    $blocker = student();
    $viewer->blocking()->attach($blocked);
    $blocker->blocking()->attach($viewer);

    Post::factory()->by($blocked)->create();
    Post::factory()->by($blocker)->create();
    Post::factory()->by(student())->create(['status' => ContentStatus::Removed]);

    expect(feedIds($viewer))->toBe([]);
});

it('limits the following tab to followed accounts and yourself', function () {
    $viewer = student();
    $friend = student();
    $viewer->following()->attach($friend);

    $mine = Post::factory()->by($viewer)->create();
    $theirs = Post::factory()->by($friend)->create();
    Post::factory()->by(student())->create();

    expect(feedIds($viewer, 'following'))->toEqualCanonicalizing([$mine->id, $theirs->id]);
});

it('paginates with a cursor', function () {
    $viewer = student();
    Post::factory()->count(25)->by(student())->create();

    $first = $this->actingAs($viewer)->getJson(route('v1.feed', ['tab' => 'campus']))->assertJsonCount(20, 'data');
    $cursor = $first->json('meta.next_cursor');

    $this->actingAs($viewer)->getJson(route('v1.feed', ['tab' => 'campus', 'cursor' => $cursor]))->assertJsonCount(5, 'data');
});

it('lets unverified students read but not post', function () {
    $viewer = student(verified: false);
    Post::factory()->by(student())->create();

    expect(feedIds($viewer))->toHaveCount(1);

    $this->actingAs($viewer)
        ->postJson(route('v1.posts.store'), ['type' => 'text', 'audience' => 'campus', 'body' => 'hi'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Verify your campus email to post.');
});

it('returns 404 for posts the viewer cannot see', function () {
    $author = student();
    $post = Post::factory()->by($author)->audience(PostAudience::Followers)->create();

    $this->actingAs(student())->getJson(route('v1.posts.show', $post))->assertNotFound();
});
