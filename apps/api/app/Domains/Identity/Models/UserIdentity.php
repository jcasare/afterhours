<?php

namespace App\Domains\Identity\Models;

use App\Domains\Identity\Enums\IdentityProvider;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A linked external sign-in (Google, later Apple). */
class UserIdentity extends Model
{
    protected $fillable = ['provider', 'provider_user_id', 'email'];

    protected function casts(): array
    {
        return ['provider' => IdentityProvider::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
