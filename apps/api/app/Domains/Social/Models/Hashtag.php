<?php

namespace App\Domains\Social\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Hashtag extends Model
{
    protected $fillable = ['tag', 'display', 'posts_count', 'is_hidden', 'last_used_at'];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean', 'last_used_at' => 'datetime'];
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_hashtag')->withPivot('campus_id', 'created_at');
    }
}
