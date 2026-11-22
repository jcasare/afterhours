<?php

use App\Domains\Campus\Http\Controllers\CampusController;
use App\Domains\Campus\Http\Controllers\MyCampusController;
use App\Domains\Media\Http\Controllers\MediaController;
use App\Domains\Messaging\Http\Controllers\ConversationController;
use App\Domains\Messaging\Http\Controllers\MessageController;
use App\Domains\Notifications\Http\Controllers\ActivityController;
use App\Domains\Notifications\Http\Controllers\NotificationSettingsController;
use App\Domains\Notifications\Http\Controllers\PushTokenController;
use App\Domains\Safety\Http\Controllers\BlockController;
use App\Domains\Safety\Http\Controllers\ReportController;
use App\Domains\Social\Http\Controllers\CommentController;
use App\Domains\Social\Http\Controllers\FeedController;
use App\Domains\Social\Http\Controllers\FollowController;
use App\Domains\Social\Http\Controllers\HashtagController;
use App\Domains\Social\Http\Controllers\PeopleSearchController;
use App\Domains\Social\Http\Controllers\InteractionController;
use App\Domains\Social\Http\Controllers\PostController;
use App\Domains\Social\Http\Controllers\ReactionController;
use App\Domains\Social\Http\Controllers\UserController;
use App\Domains\Identity\Http\Controllers\ContactController;
use App\Domains\Identity\Http\Controllers\DeviceController;
use App\Domains\Identity\Http\Controllers\MeController;
use App\Domains\Identity\Http\Controllers\ProviderSignInController;
use App\Domains\Identity\Http\Controllers\SessionController;
use App\Domains\Identity\Http\Controllers\SignInCodeController;
use App\Domains\Identity\Http\Controllers\TwoStepChallengeController;
use App\Domains\Identity\Http\Controllers\TwoStepSettingsController;
use App\Domains\Identity\Http\Controllers\UsernameAvailabilityController;
use App\Domains\Identity\Http\Controllers\UsernameSuggestionController;
use App\Http\Controllers\Api\V1\MetaController;
use Illuminate\Support\Facades\Route;

Route::get('meta', MetaController::class)->name('meta');
Route::get('campuses', [CampusController::class, 'index'])->name('campuses.index');

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('code', [SignInCodeController::class, 'store'])->middleware('throttle:auth-code')->name('code');
    Route::post('code/verify', [SignInCodeController::class, 'verify'])->middleware('throttle:auth')->name('code.verify');
    Route::post('{provider}', ProviderSignInController::class)
        ->whereIn('provider', ['google', 'apple'])
        ->middleware('throttle:auth')
        ->name('provider');
    Route::post('two-step', [TwoStepChallengeController::class, 'verify'])->middleware('throttle:auth')->name('two-step');
    Route::post('two-step/resend', [TwoStepChallengeController::class, 'resend'])->middleware('throttle:auth-code')->name('two-step.resend');
    Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth:sanctum')->name('logout');
});

Route::get('usernames/suggestions', UsernameSuggestionController::class)
    ->middleware('throttle:lookups')
    ->name('usernames.suggestions');
Route::get('usernames/{username}', UsernameAvailabilityController::class)
    ->middleware('throttle:lookups')
    ->name('usernames.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('media', [MediaController::class, 'store'])->middleware('throttle:posting')->name('media.store');

    Route::get('feed', FeedController::class)->name('feed');
    Route::post('posts', [PostController::class, 'store'])->middleware('throttle:posting')->name('posts.store');
    Route::get('posts/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::put('posts/{post}/reaction', [ReactionController::class, 'update'])->name('posts.reaction.update');
    Route::delete('posts/{post}/reaction', [ReactionController::class, 'destroy'])->name('posts.reaction.destroy');
    Route::get('posts/{post}/comments', [CommentController::class, 'index'])->name('posts.comments.index');
    Route::post('posts/{post}/comments', [CommentController::class, 'store'])->middleware('throttle:commenting')->name('posts.comments.store');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    Route::get('hashtags/trending', [HashtagController::class, 'trending'])->name('hashtags.trending');
    Route::get('hashtags/search', [HashtagController::class, 'search'])->middleware('throttle:lookups')->name('hashtags.search');
    Route::get('hashtags/{tag}', [HashtagController::class, 'show'])->name('hashtags.show');
    Route::get('hashtags/{tag}/posts', [HashtagController::class, 'posts'])->name('hashtags.posts');
    Route::get('people/search', PeopleSearchController::class)->middleware('throttle:lookups')->name('people.search');

    Route::get('users/{username}', [UserController::class, 'show'])->name('users.show');
    Route::get('users/{username}/posts', [UserController::class, 'posts'])->name('users.posts');
    Route::get('users/{username}/followers', [UserController::class, 'followers'])->name('users.followers');
    Route::get('users/{username}/following', [UserController::class, 'following'])->name('users.following');
    Route::put('users/{username}/follow', [FollowController::class, 'store'])->name('users.follow');
    Route::delete('users/{username}/follow', [FollowController::class, 'destroy'])->name('users.unfollow');
    Route::put('users/{username}/block', [BlockController::class, 'store'])->name('users.block');
    Route::delete('users/{username}/block', [BlockController::class, 'destroy'])->name('users.unblock');

    Route::get('conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('conversations/unread', [ConversationController::class, 'unread'])->name('conversations.unread');
    Route::post('conversations', [ConversationController::class, 'store'])->middleware('throttle:conversations')->name('conversations.store');
    Route::post('conversations/groups', [ConversationController::class, 'storeGroup'])->middleware('throttle:conversations')->name('conversations.groups');
    Route::get('conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::patch('conversations/{conversation}', [ConversationController::class, 'update'])->name('conversations.update');
    Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy'])->name('conversations.destroy');
    Route::post('conversations/{conversation}/accept', [ConversationController::class, 'accept'])->name('conversations.accept');
    Route::post('conversations/{conversation}/read', [ConversationController::class, 'read'])->name('conversations.read');
    Route::get('conversations/{conversation}/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('conversations/{conversation}/messages', [MessageController::class, 'store'])->middleware('throttle:messaging')->name('messages.store');
    Route::delete('messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
    Route::put('messages/{message}/reaction', [MessageController::class, 'react'])->name('messages.react');
    Route::delete('messages/{message}/reaction', [MessageController::class, 'unreact'])->name('messages.unreact');

    Route::post('reports', [ReportController::class, 'store'])->middleware('throttle:commenting')->name('reports.store');
    Route::post('interactions', [InteractionController::class, 'store'])->middleware('throttle:signals')->name('interactions.store');
});

Route::middleware('auth:sanctum')->prefix('me')->name('me.')->group(function () {
    Route::get('/', [MeController::class, 'show'])->name('show');
    Route::patch('/', [MeController::class, 'update'])->name('update');
    Route::delete('/', [MeController::class, 'destroy'])->middleware('throttle:auth')->name('destroy');
    Route::put('campus', [MyCampusController::class, 'update'])->name('campus.update');

    Route::post('contacts', [ContactController::class, 'store'])->middleware('throttle:auth-code')->name('contacts.store');
    Route::post('contacts/verify', [ContactController::class, 'verify'])->middleware('throttle:auth')->name('contacts.verify');
    Route::delete('contacts/{channel}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    Route::post('two-step', [TwoStepSettingsController::class, 'enable'])->name('two-step.enable');
    Route::post('two-step/backup-codes', [TwoStepSettingsController::class, 'regenerate'])->middleware('throttle:auth')->name('two-step.codes');
    Route::post('two-step/disable-code', [TwoStepSettingsController::class, 'sendDisableCode'])->middleware('throttle:auth-code')->name('two-step.disable-code');
    Route::delete('two-step', [TwoStepSettingsController::class, 'disable'])->middleware('throttle:auth')->name('two-step.disable');

    Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
    Route::get('activity/unread', [ActivityController::class, 'unread'])->name('activity.unread');
    Route::post('activity/read', [ActivityController::class, 'markRead'])->name('activity.read');
    Route::get('notification-settings', [NotificationSettingsController::class, 'show'])->name('notification-settings.show');
    Route::patch('notification-settings', [NotificationSettingsController::class, 'update'])->name('notification-settings.update');
    Route::put('push-token', [PushTokenController::class, 'update'])->name('push-token.update');
    Route::delete('push-token', [PushTokenController::class, 'destroy'])->name('push-token.destroy');

    Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->whereNumber('device')->name('devices.destroy');
    Route::post('campus/email', [MyCampusController::class, 'requestEmailCode'])
        ->middleware('throttle:auth-code')
        ->name('campus.email');
    Route::post('campus/email/verify', [MyCampusController::class, 'verifyEmail'])
        ->middleware('throttle:auth')
        ->name('campus.email.verify');
});
