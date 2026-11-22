<?php

use App\Domains\Notifications\Jobs\SendActivityPush;
use App\Domains\Notifications\Models\ActivityItem;
use App\Domains\Social\Models\Post;
use Illuminate\Support\Facades\Queue;

beforeEach(fn () => Queue::fake());

function react($user, $post, $type = 'fire')
{
    return test()->actingAs($user)->putJson(route('v1.posts.reaction.update', $post), ['type' => $type]);
}

it('groups reactions on a post into one unread row', function () {
    $author = student();
    $post = Post::factory()->by($author)->create();
    [$ama, $kofi] = [student(), student()];

    react($ama, $post);
    react($kofi, $post);
    react($ama, $post, 'heart'); // changing a reaction adds nobody

    $item = ActivityItem::sole();
    expect($item->actors_count)->toBe(2)->and($item->actor_ids)->toBe([$ama->id, $kofi->id]);

    $this->actingAs($author)->getJson(route('v1.me.activity.index'))
        ->assertJsonPath('data.0.text', "{$kofi->display_name} and 1 other reacted to your post")
        ->assertJsonPath('data.0.actors.0.id', $kofi->id)
        ->assertJsonPath('data.0.url', "/post/{$post->id}")
        ->assertJsonPath('data.0.read', false);
});

it('starts a new group once the old one is read', function () {
    $author = student();
    $post = Post::factory()->by($author)->create();

    react(student(), $post);
    $this->actingAs($author)->postJson(route('v1.me.activity.read'))->assertJsonPath('data.count', 0);
    react(student(), $post);

    expect(ActivityItem::count())->toBe(2);
    $this->actingAs($author)->getJson(route('v1.me.activity.unread'))->assertJsonPath('data.count', 1);
});

it('never notifies you about yourself or across a block', function () {
    $author = student();
    $post = Post::factory()->by($author)->create();
    $blocked = student();
    $author->blocking()->attach($blocked);

    react($author, $post);
    $this->actingAs($blocked)->putJson(route('v1.users.follow', $author->username));

    expect(ActivityItem::count())->toBe(0);
});

it('tells the thread starter about replies and the post author about comments, once each', function () {
    $author = student();
    $post = Post::factory()->by($author)->create();
    $starter = student();
    $replier = student();

    $root = $this->actingAs($starter)->postJson(route('v1.posts.comments.store', $post), ['body' => 'First!'])->json('data.id');
    $this->actingAs($replier)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Agreed', 'parent_id' => $root]);

    expect(ActivityItem::where('user_id', $starter->id)->sole()->type->value)->toBe('reply')
        ->and(ActivityItem::where('user_id', $author->id)->sole())->actors_count->toBe(2)->preview->toBe('Agreed');

    // Replying in your own post's thread: the author hears it once, as a reply.
    $this->actingAs($replier)->postJson(route('v1.posts.comments.store', $post), ['body' => 'To you', 'parent_id' => $root]);
    $mine = $this->actingAs($author)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Thread', ])->json('data.id');
    $this->actingAs($replier)->postJson(route('v1.posts.comments.store', $post), ['body' => 'Hi', 'parent_id' => $mine]);

    expect(ActivityItem::where('user_id', $author->id)->where('type', 'reply')->count())->toBe(1)
        ->and(ActivityItem::where('user_id', $author->id)->where('type', 'comment')->count())->toBe(1);
});

it('notifies on new follows only', function () {
    $target = student();
    $fan = student();

    $this->actingAs($fan)->putJson(route('v1.users.follow', $target->username));
    $this->actingAs($fan)->putJson(route('v1.users.follow', $target->username));

    $this->actingAs($target)->getJson(route('v1.me.activity.index'))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.url', "/u/{$fan->username}");
});

it('queues a push for the first activity in a group, not for every reaction', function () {
    $post = Post::factory()->by(student())->create();

    react(student(), $post);
    react(student(), $post);

    Queue::assertPushed(SendActivityPush::class, 1);
});
