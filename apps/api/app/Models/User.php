<?php

namespace App\Models;

use App\Domains\Campus\Models\Campus;
use App\Domains\Campus\Models\CampusMembership;
use App\Domains\Identity\Enums\Audience;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Models\Profile;
use App\Domains\Identity\Models\UserIdentity;
use App\Domains\Media\Models\Media;
use App\Domains\Social\Models\Post;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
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

    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'follows', 'follower_id', 'followee_id')->withPivot('created_at');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'follows', 'followee_id', 'follower_id')->withPivot('created_at');
    }

    public function blocking(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'blocks', 'blocker_id', 'blocked_id')->withPivot('created_at');
    }

    /** Ids of users this user blocked or was blocked by. Use as a subquery. */
    public function blockedEitherWay(): QueryBuilder
    {
        return DB::table('blocks')->select('blocked_id')->where('blocker_id', $this->id)
            ->union(DB::table('blocks')->select('blocker_id')->where('blocked_id', $this->id));
    }

    public function hasBlockBetween(User $other): bool
    {
        return DB::table('blocks')
            ->where(fn ($q) => $q->where('blocker_id', $this->id)->where('blocked_id', $other->id))
            ->orWhere(fn ($q) => $q->where('blocker_id', $other->id)->where('blocked_id', $this->id))
            ->exists();
    }

    /** Whether the viewer may see this profile's details and lists, per its visibility setting. */
    public function profileVisibleTo(User $viewer): bool
    {
        if ($viewer->is($this)) {
            return true;
        }

        return match ($this->profile?->visibility ?? Audience::Campus) {
            Audience::Everyone => true,
            Audience::Campus => $this->primaryMembership?->campus_id !== null
                && $this->primaryMembership->campus_id === $viewer->primaryMembership?->campus_id,
            Audience::Followers => $viewer->following()->whereKey($this->id)->exists(),
            Audience::Nobody => false,
        };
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
