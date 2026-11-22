<?php

namespace App\Domains\Media\Jobs;

use App\Domains\Media\Models\Media;
use App\Domains\Media\Video\Ffmpeg;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class TranscodeVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 360;

    public function __construct(public readonly string $mediaId) {}

    public function handle(Ffmpeg $ffmpeg): void
    {
        $media = Media::find($this->mediaId);
        if (! $media || $media->status === 'ready') {
            return;
        }

        $disk = Storage::disk($media->disk);
        $output = "{$media->directory}/video.mp4";

        $ffmpeg->transcode($disk->path($media->variants['source']['path']), $disk->path($output), config('media.video.max_edge'));

        // The original upload is dropped once the clean copy exists.
        $disk->delete($media->variants['source']['path']);
        $media->forceFill([
            'status' => 'ready',
            'size' => $disk->size($output),
            'variants' => ['video' => ['path' => $output], 'poster' => $media->variants['poster']],
        ])->save();
    }

    public function failed(Throwable $e): void
    {
        Media::whereKey($this->mediaId)->update(['status' => 'failed']);
    }
}
