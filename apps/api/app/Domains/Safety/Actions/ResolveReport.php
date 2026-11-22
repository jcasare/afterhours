<?php

namespace App\Domains\Safety\Actions;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Safety\Enums\ReportStatus;
use App\Domains\Safety\Models\Report;
use App\Domains\Shared\Realtime;
use App\Domains\Social\Enums\ContentStatus;
use App\Domains\Social\Events\PostRemoved;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ResolveReport
{
    /**
     * Actioning removes the content (or suspends the account) and closes every open report on
     * the same subject, so moderators never handle the same thing twice.
     */
    public function __invoke(Report $report, User $moderator, ReportStatus $outcome): void
    {
        DB::transaction(function () use ($report, $moderator, $outcome) {
            if ($outcome === ReportStatus::Actioned) {
                $this->takeDown($report->subject);
            }

            Report::where('subject_type', $report->subject_type)
                ->where('subject_id', $report->subject_id)
                ->where('status', ReportStatus::Open)
                ->update(['status' => $outcome, 'resolved_by' => $moderator->id, 'resolved_at' => now()]);
        });
    }

    private function takeDown(mixed $subject): void
    {
        match (true) {
            $subject instanceof Post => tap($subject->update(['status' => ContentStatus::Removed]), fn () => Realtime::emit(new PostRemoved($subject->id))),
            $subject instanceof Comment => $subject->update(['status' => ContentStatus::Removed]),
            $subject instanceof User => tap($subject, function (User $user) {
                $user->forceFill(['status' => UserStatus::Suspended])->save();
                $user->tokens()->delete();
            }),
            default => null,
        };
    }
}
