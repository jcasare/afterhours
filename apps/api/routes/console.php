<?php

use App\Domains\Notifications\Models\ActivityItem;
use Illuminate\Support\Facades\Schedule;

Schedule::command('media:prune-orphans')->daily()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('model:prune', ['--model' => [ActivityItem::class]])->daily();
