<?php

use App\Domains\Media\Actions\StoreImage;
use App\Domains\Media\MediaPurpose;
use App\Domains\Messaging\Jobs\SendMessagePush;
use App\Domains\Messaging\Models\Message;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Queue::fake());

function startChat(User $from, User $to)
{
    return test()->actingAs($from)->postJson(route('v1.conversations.store'), ['username' => $to->username]);
}

function say(User $from, string $conversation, string $body, ?string $clientId = null)
{
    return test()->actingAs($from)->postJson(route('v1.messages.store', $conversation), [
        'client_id' => $clientId ?? str()->uuid()->toString(), 'type' => 'text', 'body' => $body,
    ]);
}

it('starts one direct chat per pair and lands in the inbox on the same campus', function () {
    [$ama, $kofi] = [student(), student()];

    $id = startChat($ama, $kofi)->assertCreated()->json('data.id');
    expect(startChat($kofi, $ama)->json('data.id'))->toBe($id);

    say($ama, $id, 'Chale, you dey come?')->assertCreated();

    $this->actingAs($kofi)->getJson(route('v1.conversations.index'))
        ->assertJsonPath('data.0.id', $id)
        ->assertJsonPath('data.0.unread_count', 1)
        ->assertJsonPath('data.0.last_message.preview', 'Chale, you dey come?');
    Queue::assertPushed(SendMessagePush::class);
});

it('sends messages from outside the allowed audience to requests, with media hidden until accepted', function () {
    Storage::fake('public');
    $sender = student();
    $picky = student();
    $picky->profile->update(['allow_messages_from' => 'followers']);

    $id = startChat($sender, $picky)->json('data.id');
    $photo = app(StoreImage::class)($sender, UploadedFile::fake()->image('p.jpg', 300, 300), MediaPurpose::Message);
    $this->actingAs($sender)->postJson(route('v1.messages.store', $id), ['client_id' => 'c1', 'type' => 'photo', 'media_id' => $photo->id])->assertCreated();

    $this->actingAs($picky)->getJson(route('v1.conversations.index'))->assertJsonCount(0, 'data');
    $this->actingAs($picky)->getJson(route('v1.conversations.index', ['state' => 'requested']))->assertJsonCount(1, 'data');
    $this->actingAs($picky)->getJson(route('v1.messages.index', $id))
        ->assertJsonPath('data.0.media', null)
        ->assertJsonPath('data.0.media_hidden', true);

    $this->actingAs($picky)->postJson(route('v1.conversations.accept', $id))->assertJsonPath('data.state', 'active');
    $this->actingAs($picky)->getJson(route('v1.messages.index', $id))->assertJsonPath('data.0.media.kind', 'image');
});

it('caps messages to someone who has not accepted the request', function () {
    $sender = student();
    $picky = student();
    $picky->profile->update(['allow_messages_from' => 'nobody']);
    $id = startChat($sender, $picky)->json('data.id');

    foreach (range(1, 5) as $i) {
        say($sender, $id, "hi {$i}")->assertCreated();
    }
    say($sender, $id, 'hi 6')->assertJsonValidationErrors('conversation');
});

it('never duplicates a retried send', function () {
    [$a, $b] = [student(), student()];
    $id = startChat($a, $b)->json('data.id');

    say($a, $id, 'once', 'same-client-id')->assertCreated();
    say($a, $id, 'once', 'same-client-id')->assertOk();

    expect(Message::count())->toBe(1);
});

it('blocks stop new chats and new messages', function () {
    [$a, $b] = [student(), student()];
    $id = startChat($a, $b)->json('data.id');
    $b->blocking()->attach($a);

    say($a, $id, 'hello?')->assertJsonValidationErrors('conversation');
    startChat($a, $b)->assertJsonValidationErrors('username');
});

it('keeps conversations private to participants', function () {
    [$a, $b] = [student(), student()];
    $id = startChat($a, $b)->json('data.id');
    say($a, $id, 'secret');

    $outsider = student();
    $this->actingAs($outsider)->getJson(route('v1.messages.index', $id))->assertNotFound();
    say($outsider, $id, 'let me in')->assertNotFound();
});

it('tracks read state and polls only new messages', function () {
    [$a, $b] = [student(), student()];
    $id = startChat($a, $b)->json('data.id');
    $first = say($a, $id, 'one')->json('data.id');
    say($a, $id, 'two');

    $this->actingAs($b)->getJson(route('v1.messages.index', [$id, 'after' => $first]))->assertJsonCount(1, 'data')->assertJsonPath('data.0.body', 'two');

    $latest = Message::latest('id')->value('id');
    $this->actingAs($b)->postJson(route('v1.conversations.read', $id), ['message_id' => $latest])->assertNoContent();
    $this->actingAs($b)->getJson(route('v1.conversations.unread'))->assertJsonPath('data.conversations', 0);
});

it('lets senders delete for everyone and anyone react', function () {
    [$a, $b] = [student(), student()];
    $id = startChat($a, $b)->json('data.id');
    $msg = say($a, $id, 'oops')->json('data.id');

    $this->actingAs($b)->putJson(route('v1.messages.react', $msg), ['type' => 'laugh'])->assertNoContent();
    $this->actingAs($b)->deleteJson(route('v1.messages.destroy', $msg))->assertNotFound();
    $this->actingAs($a)->deleteJson(route('v1.messages.destroy', $msg))->assertNoContent();

    $this->actingAs($b)->getJson(route('v1.messages.index', $id))
        ->assertJsonPath('data.0.deleted', true)
        ->assertJsonPath('data.0.body', null);
});

it('creates groups and puts outsiders in requests', function () {
    $owner = student();
    [$friend, $picky] = [student(), student()];
    $picky->profile->update(['allow_messages_from' => 'nobody']);

    $id = $this->actingAs($owner)->postJson(route('v1.conversations.groups'), [
        'title' => 'Level 300 CS', 'usernames' => [$friend->username, $picky->username],
    ])->assertCreated()->assertJsonPath('data.title', 'Level 300 CS')->json('data.id');

    say($owner, $id, 'Welcome!');
    $this->actingAs($friend)->getJson(route('v1.conversations.index'))->assertJsonCount(1, 'data');
    $this->actingAs($picky)->getJson(route('v1.conversations.index', ['state' => 'requested']))->assertJsonCount(1, 'data');
});

it('lets participants report a message', function () {
    [$a, $b] = [student(), student()];
    $id = startChat($a, $b)->json('data.id');
    $msg = say($a, $id, 'send me your MoMo code')->json('data.id');

    $this->actingAs($b)->postJson(route('v1.reports.store'), ['subject_type' => 'message', 'subject_id' => $msg, 'reason' => 'spam'])->assertCreated();
    $this->actingAs(student())->postJson(route('v1.reports.store'), ['subject_type' => 'message', 'subject_id' => $msg, 'reason' => 'spam'])->assertNotFound();
});
