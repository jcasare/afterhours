<?php

namespace App\Domains\Identity\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\PersonalAccessToken;

/** An app install a student signed in from. Trusted devices skip the second step. */
class UserDevice extends Model
{
    protected $fillable = ['device_hash', 'name', 'trusted_at', 'last_seen_at'];

    protected $hidden = ['device_hash'];

    protected function casts(): array
    {
        return ['trusted_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }

    public static function hashOf(string $deviceId): string
    {
        return hash_hmac('sha256', $deviceId, config('app.key'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(PersonalAccessToken::class, 'user_device_id');
    }
}
