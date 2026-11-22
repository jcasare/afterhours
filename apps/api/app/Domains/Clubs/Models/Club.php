<?php

namespace App\Domains\Clubs\Models;

use App\Domains\Campus\Models\Campus;
use App\Domains\Clubs\Enums\ClubCategory;
use App\Domains\Clubs\Enums\ClubRole;
use App\Domains\Clubs\Enums\ClubStatus;
use App\Domains\Clubs\Enums\JoinPolicy;
use App\Domains\Clubs\Enums\JoinRequestStatus;
use App\Domains\Clubs\Policies\ClubPolicy;
use App\Domains\Media\Models\Media;
use App\Domains\Messaging\Models\Conversation;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Database\Factories\ClubFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UsePolicy(ClubPolicy::class)]
class Club extends Model
{
    /** @use HasFactory<ClubFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'campus_id', 'handle', 'name', 'category', 'description', 'rules', 'logo_media_id', 'cover_media_id',
        'join_policy', 'status', 'review_note', 'reviewed_by', 'reviewed_at', 'created_by',
    ];

    protected $attributes = [
        'status' => 'pending',
        'join_policy' => 'open',
        'members_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'category' => ClubCategory::class,
            'status' => ClubStatus::class,
            'join_policy' => JoinPolicy::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'handle';
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function founder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ClubMembership::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'club_memberships')->withPivot(['role', 'joined_at']);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(ClubJoinRequest::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function conversation(): HasOne
    {
        return $this->hasOne(Conversation::class);
    }

    public function isLive(): bool
    {
        return $this->status === ClubStatus::Approved;
    }

    /** @var array<string, ?ClubRole> Memoised per instance; policies ask several times per request. */
    private array $roles = [];

    public function roleOf(?User $user): ?ClubRole
    {
        if (! $user) {
            return null;
        }

        if (! array_key_exists($user->id, $this->roles)) {
            $role = $this->memberships()->where('user_id', $user->id)->value('role');
            $this->roles[$user->id] = $role ? ClubRole::from($role) : null;
        }

        return $this->roles[$user->id];
    }

    public function forgetRoles(): void
    {
        $this->roles = [];
    }

    public function pendingRequestFrom(User $user): ?ClubJoinRequest
    {
        return $this->joinRequests()->where('user_id', $user->id)->where('status', JoinRequestStatus::Pending)->first();
    }

    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('clubs.status', ClubStatus::Approved);
    }

    protected static function newFactory(): ClubFactory
    {
        return ClubFactory::new();
    }
}
