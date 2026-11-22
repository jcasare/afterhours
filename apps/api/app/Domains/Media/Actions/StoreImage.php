<?php

namespace App\Domains\Media\Actions;

use App\Domains\Media\MediaPurpose;
use App\Domains\Media\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

/**
 * Re-encodes an upload to WebP variants. Re-encoding drops EXIF (including GPS),
 * and the original file is never stored.
 */
final class StoreImage
{
    public function __invoke(User $user, UploadedFile $file, MediaPurpose $purpose): Media
    {
        $image = (new ImageManager(new Driver, autoOrientation: true))->read($file->getRealPath());
        $disk = config('media.disk');
        $directory = 'media/'.Str::ulid()->toBase32();
        $variants = [];
        $bytes = 0;

        foreach (config("media.variants.{$purpose->value}") as $name => $edge) {
            $this->fit($image, $purpose, $edge);
            $encoded = (string) $image->toWebp(quality: config('media.webp_quality'));
            $path = "{$directory}/{$name}.webp";

            Storage::disk($disk)->put($path, $encoded, 'public');
            $variants[$name] = ['path' => $path, 'width' => $image->width(), 'height' => $image->height()];
            $bytes += strlen($encoded);
        }

        return $user->media()->create([
            'purpose' => $purpose,
            'disk' => $disk,
            'directory' => $directory,
            'width' => $variants['full']['width'],
            'height' => $variants['full']['height'],
            'size' => $bytes,
            'variants' => $variants,
        ]);
    }

    private function fit(ImageInterface $image, MediaPurpose $purpose, int $edge): void
    {
        $purpose === MediaPurpose::Avatar
            ? $image->cover($edge, $edge)
            : $image->scaleDown($edge, $edge);
    }
}
