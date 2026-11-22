<?php

namespace App\Models;

use App\Domains\Campus\Models\Campus;
use App\Domains\Campus\Models\CampusMembership;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Models\Profile;
use App\Domains\Identity\Models\UserIdentity;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUlids, Notifiable;

    protected $fillable = [
        'username',
        'display_name',
        'email',
        'email_verified_at',
        'phone',
        'phone_verified_at',
    ];

    // Mirrors the column defaults so new instances are correct before a reload.
    protected $attributes = [
        'status' => 'active',
        'is_staff' => false,
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_staff' => 'boolean',
            'status' => UserStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::created(fn (User $user) => $user->profile()->create());
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function identities(): HasMany
    {
        return $this->hasMany(UserIdentity::class);
    }

    public function campusMemberships(): HasMany
    {
        return $this->hasMany(CampusMembership::class);
    }

    public function primaryMembership(): HasOne
    {
        return $this->hasOne(CampusMembership::class)->where('is_primary', true);
    }

    public function campus(): HasOneThrough
    {
        return $this->hasOneThrough(Campus::class, CampusMembership::class, 'user_id', 'id', 'id', 'campus_id')
            ->where('campus_memberships.is_primary', true);
    }

    public function needsOnboarding(): bool
    {
        return $this->username === null || $this->primaryMembership === null;
    }

    public function isCampusVerified(): bool
    {
        return $this->primaryMembership?->verified_at !== null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_staff && $this->status === UserStatus::Active;
    }

    public function getFilamentName(): string
    {
        return $this->display_name ?? $this->username ?? $this->email ?? 'Staff';
    }
}
