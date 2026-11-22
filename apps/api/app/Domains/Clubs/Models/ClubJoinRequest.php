<?php

namespace App\Domains\Clubs\Models;

use App\Domains\Clubs\Enums\JoinRequestStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClubJoinRequest extends Model
{
    protected $fillable = ['club_id', 'user_id', 'status', 'message', 'decided_by', 'decided_at'];

    protected function casts(): array
    {
        return ['status' => JoinRequestStatus::class, 'decided_at' => 'datetime'];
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
