<?php

namespace App\Domains\Messaging\Models;

use App\Domains\Media\Models\Media;
use App\Domains\Messaging\Enums\MessageType;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ULIDs sort by time, so message ids double as read cursors. */
class Message extends Model
{
    use HasUlids;

    protected $fillable = ['sender_id', 'client_id', 'type', 'body', 'media_id', 'reply_to_id', 'edited_at', 'deleted_at'];

    protected function casts(): array
    {
        return ['type' => MessageType::class, 'edited_at' => 'datetime', 'deleted_at' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }
}
