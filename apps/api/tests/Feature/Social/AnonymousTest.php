<?php

use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Social\Models\Post;
use App\Models\User;

function anonymousPost(User $author, string $body = 'Hot take, no names'): string
{
    return test()->actingAs($author)
        ->postJson(route('v1.posts.store'), ['type' => 'text', 'audience' => 'campus', 'body' => $body, 'anonymous' => true])
        ->assertCreated()
        ->json('data.id');
}

it('hides the author of an anonymous post from everyone but them', function () {
    $author = student();
    $id = anonymousPost($author);

    $this->actingAs(student())->getJson(route('v1.posts.show', $id))
        ->assertJsonPath('data.is_anonymous', true)
        ->assertJsonPath('data.author.display_name', 'Anonymous')
        ->assertJsonPath('data.author.username', null)
        ->assertJsonPath('data.viewer.is_author', false)
        ->assertJsonMissing(['username' => $author->username]);

    $this->actingAs($author)->getJson(route('v1.posts.show', $id))->assertJsonPath('data.viewer.is_author', true);
});

it('keeps anonymous posts off the author profile and its count for others', function () {
    $author = student();
    anonymousPost($author);
    Post::factory()->by($author)->create();

    $this->actingAs(student())->getJson(route('v1.users.posts', $author->username))->assertJsonCount(1, 'data');
    $this->actingAs(student())->getJson(route('v1.users.show', $author->username))->assertJsonPath('data.counts.posts', 1);
    $this->actingAs($author)->getJson(route('v1.users.posts', $author->username))->assertJsonCount(2, 'data');
});

it('limits anonymous posts to three a day', function () {
    $author = student();
    foreach (range(1, 3) as $i) {
        anonymousPost($author, "Take {$i}");
    }

    $this->actingAs($author)
        ->postJson(route('v1.posts.store'), ['type' => 'text', 'audience' => 'campus', 'body' => 'One more', 'anonymous' => true])
        ->assertJsonValidationErrors('anonymous');
});

it('keeps a commenter anonymous for every later comment on that post', function () {
    $post = Post::factory()->by(student())->create();
    $commenter = student();

    $alias = $this->actingAs($commenter)->postJson(route('v1.posts.comments.store', $post), ['body' => 'First', 'anonymous' => true])
        ->assertCreated()
        ->assertJsonPath('data.author.is_anonymous', true)
        ->json('data.author.display_name');
    expect($alias)->toStartWith('Anonymous ');

    // Asking to be named later changes nothing: the thread already knows them as the alias.
    $this->actingAs($commenter)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Second', 'anonymous' => false])
        ->assertJsonPath('data.author.display_name', $alias);

    $this->actingAs($commenter)->getJson(route('v1.posts.show', $post))
        ->assertJsonPath('data.viewer.comment_identity', ['anonymous' => true, 'alias' => $alias, 'locked' => true]);
});

it('keeps a named commenter named on that post', function () {
    $post = Post::factory()->by(student())->create();
    $commenter = student();

    $this->actingAs($commenter)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Hi']);
    $this->actingAs($commenter)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Hi again', 'anonymous' => true])
        ->assertJsonPath('data.author.username', $commenter->username);
});

it('gives different people different aliases and the anonymous author "Author"', function () {
    $author = student();
    $id = anonymousPost($author);

    $a = $this->actingAs(student())->postJson(route('v1.posts.comments.store', $id), ['body' => 'a', 'anonymous' => true])->json('data.author.display_name');
    $b = $this->actingAs(student())->postJson(route('v1.posts.comments.store', $id), ['body' => 'b', 'anonymous' => true])->json('data.author.display_name');
    expect($a)->not->toBe($b);

    $this->actingAs($author)->postJson(route('v1.posts.comments.store', $id), ['body' => 'OP here', 'anonymous' => false])
        ->assertJsonPath('data.author.display_name', 'Author')
        ->assertJsonPath('data.author.is_post_author', true);
});

it('never names an anonymous commenter in notifications', function () {
    $author = student();
    $post = Post::factory()->by($author)->create();
    $commenter = student();

    $alias = $this->actingAs($commenter)->postJson(route('v1.posts.comments.store', $post), ['body' => 'masked', 'anonymous' => true])->json('data.author.display_name');

    $this->actingAs($author)->getJson(route('v1.me.activity.index'))
        ->assertJsonPath('data.0.is_anonymous', true)
        ->assertJsonPath('data.0.actors', [])
        ->assertJsonPath('data.0.text', "{$alias} commented: “masked”");

    expect(ActivityItem::first()->group_key)->toEndWith(':anon');
});

it('masks mentions from anonymous comments', function () {
    $post = Post::factory()->by(student())->create();
    $tagged = student();

    $alias = $this->actingAs(student())->postJson(route('v1.posts.comments.store', $post), ['body' => "@{$tagged->username} look", 'anonymous' => true])->json('data.author.display_name');

    $this->actingAs($tagged)->getJson(route('v1.me.activity.index'))
        ->assertJsonPath('data.0.type', 'mention')
        ->assertJsonPath('data.0.actors', [])
        ->assertJsonPath('data.0.text', fn ($text) => str_starts_with($text, "{$alias} mentioned you"));
});
