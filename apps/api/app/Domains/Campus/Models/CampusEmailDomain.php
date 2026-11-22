<?php

namespace App\Domains\Campus\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampusEmailDomain extends Model
{
    protected $fillable = ['domain'];

    protected function domain(): Attribute
    {
        return Attribute::set(fn (string $value) => strtolower(trim($value)));
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }
}
