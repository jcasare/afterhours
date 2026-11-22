<?php

namespace App\Models;

use App\Domains\Campus\Models\Campus;
use App\Domains\Campus\Models\CampusMembership;
use App\Domains\Identity\Enums\Audience;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Models\Profile;
use App\Domains\Identity\Models\UserDevice;
use App\Domains\Identity\Models\UserIdentity;
use App\Domains\Media\Models\Media;
use App\Domains\Notifications\Models\NotificationSettings;
use App\Domains\Social\Models\Post;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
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
use SensitiveParameter;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUlids, Notifiable;

    // Verification timestamps, staff and status are set explicitly with forceFill, never mass-assigned.
    protected $fillable = [
        'username',
        'display_name',
        'email',
        'phone',
    ];

    // Mirrors the column defaults so new instances are correct before a reload.
    protected $attributes = [
        'status' => 'active',
        'is_staff' => false,
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'app_authentication_secret',
        'app_authentication_recovery_codes',
        'two_step_backup_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
            'two_step_enabled_at' => 'datetime',
            'two_step_backup_codes' => 'array',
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

    public function notificationPreferences(): HasOne
    {
        return $this->hasOne(NotificationSettings::class);
    }

    /** Saved settings, or the defaults if the student never changed them. */
    public function notificationSettings(): NotificationSettings
    {
        return $this->notificationPreferences ?? new NotificationSettings;
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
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

    /** Subquery of suspended account ids, so their content drops out of every read. */
    public static function suspendedIds(): QueryBuilder
    {
        return DB::table('users')->select('id')->where('status', UserStatus::Suspended->value);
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

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email ?? $this->username ?? $this->id;
    }

    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['app_authentication_recovery_codes' => $codes])->save();
    }

    public function getFilamentName(): string
    {
        return $this->display_name ?? $this->username ?? $this->email ?? 'Staff';
    }
}
