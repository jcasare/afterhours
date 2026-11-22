<?php

namespace App\Domains\Social\Models;

use App\Domains\Campus\Models\Campus;
use App\Domains\Media\Models\Media;
use App\Domains\Social\Enums\ContentStatus;
use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Enums\PostType;
use App\Domains\Social\Policies\PostPolicy;
use App\Models\User;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(PostPolicy::class)]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = ['campus_id', 'author_id', 'type', 'body', 'audience', 'is_anonymous', 'status'];

    protected $attributes = [
        'status' => 'published',
        'reactions_count' => 0,
        'comments_count' => 0,
        'is_anonymous' => false,
    ];

    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'audience' => PostAudience::class,
            'status' => ContentStatus::class,
            'is_anonymous' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'post_media')->withPivot('position')->orderByPivot('position');
    }

    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'post_hashtag')->withPivot('campus_id', 'created_at');
    }

    public function mentionedUsers(): MorphToMany
    {
        return $this->morphToMany(User::class, 'subject', 'mentions', 'subject_id', 'user_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Everything this viewer may see: campus scoping, audience, removals and blocks in both directions. */
    #[Scope]
    protected function visibleTo(Builder $query, User $viewer): void
    {
        $campusId = $viewer->primaryMembership?->campus_id;

        $query->where('posts.status', ContentStatus::Published)
            ->where(function (Builder $q) use ($viewer, $campusId) {
                $q->where('posts.author_id', $viewer->id)
                    ->orWhere('posts.audience', PostAudience::Public)
                    ->when($campusId, fn (Builder $q) => $q->orWhere(function (Builder $q) use ($viewer, $campusId) {
                        $q->where('posts.campus_id', $campusId)->where(function (Builder $q) use ($viewer) {
                            $q->where('posts.audience', PostAudience::Campus)
                                ->orWhere(fn (Builder $q) => $q
                                    ->where('posts.audience', PostAudience::Followers)
                                    ->whereIn('posts.author_id', $viewer->following()->select('users.id')));
                        });
                    }));
            })
            ->whereNotIn('posts.author_id', $viewer->blockedEitherWay())
            ->whereNotIn('posts.author_id', User::suspendedIds());
    }

    /** Anonymous posts never surface on a profile or its counts, except to their author. */
    #[Scope]
    protected function attributableTo(Builder $query, User $author, User $viewer): void
    {
        $query->where('posts.author_id', $author->id)
            ->when(! $author->is($viewer), fn (Builder $q) => $q->where('posts.is_anonymous', false));
    }

    #[Scope]
    protected function onCampus(Builder $query, ?string $campusId): void
    {
        $query->where('posts.campus_id', $campusId);
    }

    protected static function booted(): void
    {
        // Tag counts follow deletions so trending and tag pages never inflate.
        static::deleted(fn (Post $post) => Hashtag::whereIn('id', $post->hashtags()->select('hashtags.id'))
            ->where('posts_count', '>', 0)
            ->decrement('posts_count'));
    }

    protected static function newFactory(): PostFactory
    {
        return PostFactory::new();
    }
}
