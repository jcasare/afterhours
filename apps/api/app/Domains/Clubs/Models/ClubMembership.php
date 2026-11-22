<?php

namespace App\Domains\Clubs\Models;

use App\Domains\Clubs\Enums\ClubRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClubMembership extends Model
{
    public $timestamps = false;

    protected $fillable = ['club_id', 'user_id', 'role', 'joined_at'];

    protected function casts(): array
    {
        return ['role' => ClubRole::class, 'joined_at' => 'datetime'];
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
