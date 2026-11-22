<?php

use App\Domains\Messaging\Events\ConversationEvent;
use App\Domains\Messaging\MessagingRules;
use App\Domains\Social\Events\PostRemoved;
use App\Domains\Social\Models\Post;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    Event::fake([ConversationEvent::class, PostRemoved::class]);
});

it('signals new messages to the chat and to each participant inbox, with ids only', function () {
    [$ama, $kofi] = [student(), student()];
    $id = startChat($ama, $kofi)->json('data.id');
    $messageId = say($ama, $id, 'Library at 7?')->json('data.id');

    Event::assertDispatched(ConversationEvent::class, function (ConversationEvent $e) use ($id, $messageId, $ama, $kofi) {
        $channels = collect($e->broadcastOn())->map->name->all();

        return $e->broadcastAs() === 'message.created'
            && $e->broadcastWith() === ['conversation_id' => $id, 'message_id' => $messageId, 'sender_id' => $ama->id]
            && $channels === ["private-conversations.{$id}", "private-users.{$ama->id}", "private-users.{$kofi->id}"];
    });
});

it('signals reads, reactions and deletes', function () {
    [$ama, $kofi] = [student(), student()];
    $id = startChat($ama, $kofi)->json('data.id');
    $messageId = say($ama, $id, 'hey')->json('data.id');

    $this->actingAs($kofi)->postJson(route('v1.conversations.read', $id), ['message_id' => $messageId])->assertNoContent();
    $this->actingAs($kofi)->putJson(route('v1.messages.react', $messageId), ['type' => 'fire'])->assertNoContent();
    $this->actingAs($ama)->deleteJson(route('v1.messages.destroy', $messageId))->assertNoContent();

    foreach (['conversation.read', 'message.updated', 'message.deleted'] as $name) {
        Event::assertDispatched(ConversationEvent::class, fn ($e) => $e->broadcastAs() === $name);
    }
});

it('shares typing only once everyone has accepted, and never across a block', function () {
    $rules = app(MessagingRules::class);
    $sender = student();
    $picky = student();
    $picky->profile->update(['allow_messages_from' => 'followers']);
    $id = startChat($sender, $picky)->json('data.id');
    say($sender, $id, 'hi');

    expect($rules->canShareTyping($sender, $id))->toBeFalse()
        ->and($rules->canShareTyping(student(), $id))->toBeFalse();

    $this->actingAs($picky)->postJson(route('v1.conversations.accept', $id));
    expect($rules->canShareTyping($sender, $id))->toBeTrue()
        ->and($rules->canShareTyping($picky, $id))->toBeTrue();

    $picky->blocking()->attach($sender->id);
    expect($rules->canShareTyping($sender, $id))->toBeFalse();
});

it('tells open feeds when a post is deleted', function () {
    $author = student();
    $post = Post::factory()->by($author)->create();

    $this->actingAs($author)->deleteJson(route('v1.posts.destroy', $post))->assertNoContent();

    Event::assertDispatched(PostRemoved::class, fn ($e) => $e->broadcastWith() === ['id' => $post->id] && $e->broadcastOn()->name === 'posts');
});
