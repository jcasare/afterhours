<?php

namespace App\Domains\Identity\Models;

use App\Domains\Identity\Enums\Audience;
use App\Domains\Media\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['bio', 'avatar_media_id', 'interests', 'visibility', 'allow_messages_from'];

    protected $attributes = [
        'visibility' => 'campus',
        'allow_messages_from' => 'campus',
    ];

    protected function casts(): array
    {
        return [
            'interests' => 'array',
            'visibility' => Audience::class,
            'allow_messages_from' => Audience::class,
        ];
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_media_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
