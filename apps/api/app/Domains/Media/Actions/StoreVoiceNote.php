<?php

namespace App\Domains\Media\Actions;

use App\Domains\Media\MediaPurpose;
use App\Domains\Media\Models\Media;
use App\Domains\Media\Video\Ffmpeg;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Voice notes are tiny, so they are converted during the upload and ready straight away. */
final class StoreVoiceNote
{
    public function __construct(private readonly Ffmpeg $ffmpeg) {}

    public function __invoke(User $user, UploadedFile $file, MediaPurpose $purpose): Media
    {
        $limit = config("media.audio.max_seconds.{$purpose->value}");
        if ($limit === null) {
            throw ValidationException::withMessages(['purpose' => 'Voice notes can go in comments and messages.']);
        }

        $duration = $this->ffmpeg->probeAudio($file->getRealPath());
        if ($duration === null) {
            throw ValidationException::withMessages(['file' => "That recording couldn't be read. Try again."]);
        }
        if ($duration > $limit * 1000 + 500) {
            throw ValidationException::withMessages(['file' => "Voice notes can be up to {$limit} seconds."]);
        }

        $disk = config('media.disk');
        $directory = 'media/'.Str::ulid()->toBase32();
        $path = "{$directory}/voice.m4a";
        $output = Storage::disk($disk)->path($path);
        @mkdir(dirname($output), 0775, true);

        $this->ffmpeg->voice($file->getRealPath(), $output, config('media.audio.bitrate'));

        return $user->media()->create([
            'purpose' => $purpose,
            'kind' => 'audio',
            'status' => 'ready',
            'disk' => $disk,
            'directory' => $directory,
            'width' => 0,
            'height' => 0,
            'size' => filesize($output),
            'duration_ms' => $duration,
            'variants' => [
                'audio' => ['path' => $path],
                'waveform' => $this->ffmpeg->waveform($output, config('media.audio.waveform_bars')),
            ],
        ]);
    }
}
