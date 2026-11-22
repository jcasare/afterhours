<?php

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Safety\Actions\ResolveReport;
use App\Domains\Safety\Enums\ReportReason;
use App\Domains\Safety\Enums\ReportStatus;
use App\Domains\Safety\Models\Report;
use App\Domains\Social\Enums\ContentStatus;
use App\Domains\Social\Models\Post;
use App\Models\User;

function reportOn($subject): Report
{
    return Report::create([
        'reporter_id' => student()->id,
        'subject_type' => $subject->getMorphClass(),
        'subject_id' => $subject->getKey(),
        'reason' => ReportReason::Spam,
    ]);
}

it('removes reported content and closes every open report on it', function () {
    $post = Post::factory()->by(student())->create();
    $first = reportOn($post);
    reportOn($post);
    $moderator = User::factory()->staff()->create();

    app(ResolveReport::class)($first, $moderator, ReportStatus::Actioned);

    expect($post->refresh()->status)->toBe(ContentStatus::Removed)
        ->and(Report::where('status', ReportStatus::Actioned)->count())->toBe(2);
});

it('suspends reported accounts and signs them out everywhere', function () {
    $user = student();
    $user->createToken('phone');

    app(ResolveReport::class)(reportOn($user), User::factory()->staff()->create(), ReportStatus::Actioned);

    expect($user->refresh()->status)->toBe(UserStatus::Suspended)->and($user->tokens()->count())->toBe(0);
});

it('dismisses without touching the content', function () {
    $post = Post::factory()->by(student())->create();

    app(ResolveReport::class)(reportOn($post), User::factory()->staff()->create(), ReportStatus::Dismissed);

    expect($post->refresh()->status)->toBe(ContentStatus::Published);
});

it('shows the queue to staff', function () {
    reportOn(Post::factory()->by(student())->create());

    $this->actingAs(User::factory()->staff()->withTwoFactor()->create())->get('/admin/reports')->assertOk()->assertSee('Spam');
});
