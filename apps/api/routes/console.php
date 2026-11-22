<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('media:prune-orphans')->daily()->withoutOverlapping();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
