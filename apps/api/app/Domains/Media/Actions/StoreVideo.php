<?php

namespace App\Domains\Media\Actions;

use App\Domains\Media\Jobs\TranscodeVideo;
use App\Domains\Media\MediaPurpose;
use App\Domains\Media\Models\Media;
use App\Domains\Media\Video\Ffmpeg;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Accepts a short clip, probes it, keeps the upload only until it is transcoded to H.264 MP4
 * at up to 720p (plays everywhere, light on data), and makes a poster frame straight away.
 */
final class StoreVideo
{
    public function __construct(private readonly Ffmpeg $ffmpeg) {}

    public function __invoke(User $user, UploadedFile $file, MediaPurpose $purpose): Media
    {
        $probe = $this->ffmpeg->probe($file->getRealPath());

        if ($probe === null) {
            throw ValidationException::withMessages(['file' => "That video couldn't be read. Try another clip."]);
        }
        if ($probe['duration_ms'] > config('media.video.max_seconds') * 1000 + 500) {
            throw ValidationException::withMessages(['file' => 'Videos can be up to '.config('media.video.max_seconds').' seconds.']);
        }

        $disk = config('media.disk');
        $directory = 'media/'.Str::ulid()->toBase32();
        $source = "{$directory}/source.".($file->getClientOriginalExtension() ?: 'mp4');
        Storage::disk($disk)->putFileAs($directory, $file, basename($source));

        $poster = "{$directory}/poster.webp";
        Storage::disk($disk)->put($poster, $this->posterFrom($file), 'public');

        $media = $user->media()->create([
            'purpose' => $purpose,
            'kind' => 'video',
            'status' => 'processing',
            'disk' => $disk,
            'directory' => $directory,
            'width' => $probe['width'],
            'height' => $probe['height'],
            'size' => $file->getSize(),
            'duration_ms' => $probe['duration_ms'],
            'variants' => ['source' => ['path' => $source], 'poster' => ['path' => $poster]],
        ]);

        TranscodeVideo::dispatch($media->id);

        return $media;
    }

    private function posterFrom(UploadedFile $file): string
    {
        $frame = tempnam(sys_get_temp_dir(), 'poster').'.jpg';

        try {
            $this->ffmpeg->frame($file->getRealPath(), $frame);
            $edge = config('media.video.max_edge');

            return (string) (new ImageManager(new Driver))->read($frame)->scaleDown($edge, $edge)->toWebp(quality: config('media.webp_quality'));
        } finally {
            @unlink($frame);
        }
    }
}
