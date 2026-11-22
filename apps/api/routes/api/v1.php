<?php

use App\Http\Controllers\Api\V1\MetaController;
use Illuminate\Support\Facades\Route;

Route::get('meta', MetaController::class)->name('meta');
