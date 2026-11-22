<?php

namespace App\Domains\Social\Models;

use App\Domains\Media\Models\Media;
use App\Domains\Social\Enums\ContentStatus;
use App\Domains\Social\Policies\CommentPolicy;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(CommentPolicy::class)]
class Comment extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = ['body', 'media_id', 'parent_id', 'author_id', 'anon_alias', 'status'];

    protected $attributes = [
        'status' => 'published',
        'replies_count' => 0,
    ];

    protected function casts(): array
    {
        return ['status' => ContentStatus::class];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function mentionedUsers(): MorphToMany
    {
        return $this->morphToMany(User::class, 'subject', 'mentions', 'subject_id', 'user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
