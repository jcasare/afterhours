<?php

use App\Domains\Social\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

function voice(int $seconds): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'voice').'.m4a';
    (new Process([config('media.video.ffmpeg'), '-y', '-v', 'error', '-f', 'lavfi', '-i', "sine=frequency=300:duration={$seconds}", '-c:a', 'aac', $path]))->mustRun();

    return new UploadedFile($path, 'voice.m4a', 'audio/mp4', null, true);
}

function uploadVoice($user, string $purpose, int $seconds)
{
    return test()->actingAs($user)->post(route('v1.media.store'), ['purpose' => $purpose, 'kind' => 'audio', 'file' => voice($seconds)], ['Accept' => 'application/json']);
}

beforeEach(function () {
    Storage::fake('public');
    Queue::fake();
});

it('converts a voice note to mono AAC with a waveform', function () {
    uploadVoice(student(), 'comment', 3)
        ->assertCreated()
        ->assertJsonPath('data.kind', 'audio')
        ->assertJsonPath('data.status', 'ready')
        ->assertJsonPath('data.duration_ms', fn ($ms) => $ms >= 2900 && $ms <= 3200)
        ->assertJsonCount(48, 'data.waveform');
});

it('caps voice notes at 30 seconds', function () {
    uploadVoice(student(), 'comment', 32)->assertJsonValidationErrors(['file' => 'Voice notes can be up to 30 seconds.']);
});

it('posts a voice note as a comment and notifies with a preview', function () {
    $author = student();
    $post = Post::factory()->by($author)->create();
    $commenter = student();
    $media = uploadVoice($commenter, 'comment', 2)->json('data.id');

    $this->actingAs($commenter)->postJson(route('v1.posts.comments.store', $post), ['media_id' => $media])
        ->assertCreated()
        ->assertJsonPath('data.body', null)
        ->assertJsonPath('data.media.kind', 'audio');

    expect(App\Domains\Notifications\Models\ActivityItem::where('user_id', $author->id)->sole()->preview)->toBe('🎤 Voice note');

    // The same recording can't be posted twice.
    $this->actingAs($commenter)->postJson(route('v1.posts.comments.store', $post), ['media_id' => $media])->assertJsonValidationErrors('media_id');
});

it('sends voice notes in chats', function () {
    [$a, $b] = [student(), student()];
    $chat = $this->actingAs($a)->postJson(route('v1.conversations.store'), ['username' => $b->username])->json('data.id');
    $media = uploadVoice($a, 'message', 2)->json('data.id');

    $this->actingAs($a)->postJson(route('v1.messages.store', $chat), ['client_id' => 'v1', 'type' => 'voice', 'media_id' => $media])
        ->assertCreated()
        ->assertJsonPath('data.media.kind', 'audio');
});

it('refuses voice notes for posts', function () {
    uploadVoice(student(), 'post', 2)->assertJsonValidationErrors('purpose');
});
