<?php

use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;

it('sets, changes and removes a reaction idempotently', function () {
    $post = Post::factory()->by(student())->create();
    $viewer = student();

    $this->actingAs($viewer)->putJson(route('v1.posts.reaction.update', $post), ['type' => 'fire'])
        ->assertOk()->assertJsonPath('data.reactions', 1);
    $this->actingAs($viewer)->putJson(route('v1.posts.reaction.update', $post), ['type' => 'heart'])
        ->assertJsonPath('data.reactions', 1)->assertJsonPath('data.reaction', 'heart');

    $this->actingAs($viewer)->getJson(route('v1.posts.show', $post))->assertJsonPath('data.viewer.reaction', 'heart');

    $this->actingAs($viewer)->deleteJson(route('v1.posts.reaction.destroy', $post))->assertJsonPath('data.reactions', 0);
    $this->actingAs($viewer)->deleteJson(route('v1.posts.reaction.destroy', $post))->assertJsonPath('data.reactions', 0);
});

it('threads replies one level deep and keeps counts right', function () {
    $post = Post::factory()->by(student())->create();
    $viewer = student();

    $root = $this->actingAs($viewer)->postJson(route('v1.posts.comments.store', $post), ['body' => 'First'])->assertCreated()->json('data.id');
    $reply = $this->actingAs($viewer)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Reply', 'parent_id' => $root])->json('data.id');
    $this->actingAs($viewer)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Reply to reply', 'parent_id' => $reply])
        ->assertJsonPath('data.parent_id', $root);

    expect($post->refresh()->comments_count)->toBe(3)
        ->and(Comment::find($root)->replies_count)->toBe(2);

    $this->actingAs($viewer)->getJson(route('v1.posts.comments.index', $post))
        ->assertJsonCount(1, 'data')
        ->assertJsonCount(2, 'data.0.replies');

    $this->actingAs($viewer)->deleteJson(route('v1.comments.destroy', $root))->assertNoContent();
    expect($post->refresh()->comments_count)->toBe(0);
});

it('hides comments from blocked accounts', function () {
    $post = Post::factory()->by(student())->create();
    $viewer = student();
    $troll = student();

    $this->actingAs($troll)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Ugh']);
    $viewer->blocking()->attach($troll);

    $this->actingAs($viewer)->getJson(route('v1.posts.comments.index', $post))->assertJsonCount(0, 'data');
});

it('requires a verified campus to comment', function () {
    $post = Post::factory()->by(student())->create();

    $this->actingAs(student(verified: false))
        ->postJson(route('v1.posts.comments.store', $post), ['body' => 'Hi'])
        ->assertForbidden();
});

it('lets the post author remove comments on their post', function () {
    $post = Post::factory()->by($author = student())->create();
    $comment = $this->actingAs(student())->postJson(route('v1.posts.comments.store', $post), ['body' => 'Hmm'])->json('data.id');

    $this->actingAs(student())->deleteJson(route('v1.comments.destroy', $comment))->assertForbidden();
    $this->actingAs($author)->deleteJson(route('v1.comments.destroy', $comment))->assertNoContent();
});
