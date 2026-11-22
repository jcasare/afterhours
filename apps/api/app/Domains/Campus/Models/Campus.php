<?php

namespace App\Domains\Campus\Models;

use Database\Factories\CampusFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campus extends Model
{
    /** @use HasFactory<CampusFactory> */
    use HasFactory, HasUlids;

    protected $fillable = ['slug', 'name', 'short_name', 'city', 'country', 'timezone', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function emailDomains(): HasMany
    {
        return $this->hasMany(CampusEmailDomain::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CampusMembership::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** The active campus that owns this email's domain, if any. */
    public static function forEmail(string $email): ?self
    {
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

        return $domain === ''
            ? null
            : static::query()->active()->whereRelation('emailDomains', 'domain', $domain)->first();
    }

    protected static function newFactory(): CampusFactory
    {
        return CampusFactory::new();
    }
}
