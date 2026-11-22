<?php

use App\Domains\Media\Jobs\TranscodeVideo;
use App\Domains\Media\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/** A real clip from ffmpeg's test source, so probing and transcoding run for real. */
function clip(int $seconds): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'clip').'.mp4';
    (new Process([config('media.video.ffmpeg'), '-y', '-v', 'error', '-f', 'lavfi', '-i', "testsrc=size=1280x720:rate=24:duration={$seconds}",
        '-f', 'lavfi', '-i', "sine=frequency=440:duration={$seconds}", '-shortest', '-c:v', 'libx264', '-c:a', 'aac', $path]))->mustRun();

    return new UploadedFile($path, 'clip.mp4', 'video/mp4', null, true);
}

beforeEach(function () {
    if ((new Process([config('media.video.ffprobe'), '-version']))->run() !== 0) {
        $this->markTestSkipped('ffmpeg not installed');
    }
    Storage::fake('public');
});

it('accepts a short clip, makes a poster, and transcodes in the background', function () {
    Queue::fake();
    $user = student();

    $this->actingAs($user)
        ->post(route('v1.media.store'), ['purpose' => 'message', 'file' => clip(2)], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.kind', 'video')
        ->assertJsonPath('data.status', 'processing')
        ->assertJsonPath('data.url', null)
        ->assertJsonPath('data.duration_ms', fn ($ms) => $ms >= 1900 && $ms <= 2200);

    $media = Media::sole();
    Queue::assertPushed(TranscodeVideo::class);

    (new TranscodeVideo($media->id))->handle(app(App\Domains\Media\Video\Ffmpeg::class));

    $media->refresh();
    expect($media->status)->toBe('ready')
        ->and(Storage::disk('public')->exists($media->variants['video']['path']))->toBeTrue()
        ->and(Storage::disk('public')->exists("{$media->directory}/source.mp4"))->toBeFalse();
});

it('refuses clips over 30 seconds and videos outside messages', function () {
    $user = student();

    $this->actingAs($user)->post(route('v1.media.store'), ['purpose' => 'message', 'file' => clip(32)], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors(['file' => 'Videos can be up to 30 seconds.']);

    $this->actingAs($user)->post(route('v1.media.store'), ['purpose' => 'post', 'file' => clip(1)], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors(['purpose' => 'Videos can only be sent in messages for now.']);
});
