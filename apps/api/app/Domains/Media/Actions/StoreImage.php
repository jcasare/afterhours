<?php

namespace App\Domains\Media\Actions;

use App\Domains\Media\MediaPurpose;
use App\Domains\Media\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
        $this->guardAgainstDecompressionBombs($file);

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

    /** Reads only the header, so a tiny file declaring huge dimensions is refused before decoding. */
    private function guardAgainstDecompressionBombs(UploadedFile $file): void
    {
        [$width, $height] = getimagesize($file->getRealPath()) ?: [0, 0];

        if ($width * $height === 0 || $width * $height > config('media.max_pixels')) {
            throw ValidationException::withMessages(['file' => 'That image is too large. Try a smaller photo.']);
        }
    }

    private function fit(ImageInterface $image, MediaPurpose $purpose, int $edge): void
    {
        in_array($purpose, [MediaPurpose::Avatar, MediaPurpose::ClubLogo], true)
            ? $image->cover($edge, $edge)
            : $image->scaleDown($edge, $edge);
    }
}
