<?php

namespace App\Domains\Messaging\Models;

use Illuminate\Database\Eloquent\Model;

class MessageReaction extends Model
{
    protected $fillable = ['user_id', 'type'];
}
