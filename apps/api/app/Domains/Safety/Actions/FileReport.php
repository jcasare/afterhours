<?php

namespace App\Domains\Safety\Actions;

use App\Domains\Safety\Enums\ReportReason;
use App\Domains\Safety\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class FileReport
{
    /** One report per person per subject; reporting again updates the reason. */
    public function __invoke(User $reporter, Model $subject, ReportReason $reason, ?string $details): Report
    {
        return Report::updateOrCreate(
            ['reporter_id' => $reporter->id, 'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey()],
            ['reason' => $reason, 'details' => $details, 'status' => 'open'],
        );
    }
}
