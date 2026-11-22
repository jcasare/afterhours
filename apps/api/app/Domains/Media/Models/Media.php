<?php

namespace App\Domains\Media\Models;

use App\Domains\Media\MediaPurpose;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/** A processed image. Originals are discarded after re-encoding, which also strips EXIF data. */
class Media extends Model
{
    use HasUlids;

    protected $fillable = ['purpose', 'kind', 'status', 'disk', 'directory', 'width', 'height', 'size', 'duration_ms', 'variants'];

    protected function casts(): array
    {
        return [
            'purpose' => MediaPurpose::class,
            'variants' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_media');
    }

    public function isVideo(): bool
    {
        return $this->kind === 'video';
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function url(string $variant = 'medium'): ?string
    {
        $path = $this->variants[$variant]['path'] ?? $this->variants['full']['path'] ?? $this->variants['audio']['path'] ?? null;

        return $path ? Storage::disk($this->disk)->url($path) : null;
    }

    protected static function booted(): void
    {
        static::deleted(fn (Media $media) => Storage::disk($media->disk)->deleteDirectory($media->directory));
    }
}
