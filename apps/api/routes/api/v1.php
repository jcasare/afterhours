<?php

use App\Domains\Campus\Http\Controllers\CampusController;
use App\Domains\Campus\Http\Controllers\MyCampusController;
use App\Domains\Identity\Http\Controllers\GoogleSignInController;
use App\Domains\Identity\Http\Controllers\MeController;
use App\Domains\Identity\Http\Controllers\SessionController;
use App\Domains\Identity\Http\Controllers\SignInCodeController;
use App\Domains\Identity\Http\Controllers\UsernameAvailabilityController;
use App\Domains\Identity\Http\Controllers\UsernameSuggestionController;
use App\Http\Controllers\Api\V1\MetaController;
use Illuminate\Support\Facades\Route;

Route::get('meta', MetaController::class)->name('meta');
Route::get('campuses', [CampusController::class, 'index'])->name('campuses.index');

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('code', [SignInCodeController::class, 'store'])->middleware('throttle:auth-code')->name('code');
    Route::post('code/verify', [SignInCodeController::class, 'verify'])->middleware('throttle:auth')->name('code.verify');
    Route::post('google', GoogleSignInController::class)->middleware('throttle:auth')->name('google');
    Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth:sanctum')->name('logout');
});

Route::get('usernames/suggestions', UsernameSuggestionController::class)
    ->middleware('throttle:lookups')
    ->name('usernames.suggestions');
Route::get('usernames/{username}', UsernameAvailabilityController::class)
    ->middleware('throttle:lookups')
    ->name('usernames.show');

Route::middleware('auth:sanctum')->prefix('me')->name('me.')->group(function () {
    Route::get('/', [MeController::class, 'show'])->name('show');
    Route::patch('/', [MeController::class, 'update'])->name('update');
    Route::put('campus', [MyCampusController::class, 'update'])->name('campus.update');
    Route::post('campus/email', [MyCampusController::class, 'requestEmailCode'])
        ->middleware('throttle:auth-code')
        ->name('campus.email');
    Route::post('campus/email/verify', [MyCampusController::class, 'verifyEmail'])
        ->middleware('throttle:auth')
        ->name('campus.email.verify');
});
