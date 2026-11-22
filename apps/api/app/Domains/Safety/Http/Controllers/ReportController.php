<?php

namespace App\Domains\Safety\Http\Controllers;

use App\Domains\Safety\Actions\FileReport;
use App\Domains\Safety\Enums\ReportReason;
use App\Domains\Messaging\Models\Message;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function store(Request $request, FileReport $file): JsonResponse
    {
        $validated = $request->validate([
            'subject_type' => ['required', Rule::in(['post', 'comment', 'user', 'message'])],
            'subject_id' => ['required', 'string'],
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:500'],
        ]);

        $subject = $this->resolveSubject($request->user(), $validated['subject_type'], $validated['subject_id']);
        $file($request->user(), $subject, ReportReason::from($validated['reason']), $validated['details'] ?? null);

        return response()->json(['message' => 'Thanks. Our safety team will review this.'], 201);
    }

    /** Only things the reporter can actually see can be reported. */
    private function resolveSubject(User $reporter, string $type, string $id): Model
    {
        return match ($type) {
            'post' => Post::query()->visibleTo($reporter)->findOrFail($id),
            'comment' => tap(Comment::with('post')->findOrFail($id), fn (Comment $c) => $this->authorize('view', $c->post)),
            'user' => User::findOrFail($id),
            'message' => tap(Message::findOrFail($id), fn (Message $m) => abort_unless(
                $m->conversation->participants()->where('user_id', $reporter->id)->exists(), 404,
            )),
        };
    }
}
