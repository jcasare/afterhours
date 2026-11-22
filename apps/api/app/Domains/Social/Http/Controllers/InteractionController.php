<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Social\Models\InteractionEvent;
use App\Domains\Social\Models\Post;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class InteractionController extends Controller
{
    /** Batched feed signals. Unknown posts are dropped silently so a stale client never errors. */
    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'session_id' => ['nullable', 'string', 'max:40'],
            'events' => ['required', 'array', 'max:50'],
            'events.*.post_id' => ['required', 'string'],
            'events.*.event' => ['required', Rule::in(InteractionEvent::EVENTS)],
            'events.*.surface' => ['nullable', 'string', 'max:30'],
            'events.*.position' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'events.*.dwell_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
        ]);

        // Only posts this viewer can see, so nobody can inflate signals for content they cannot reach.
        $known = Post::query()->visibleTo($request->user())
            ->whereIn('posts.id', collect($validated['events'])->pluck('post_id')->unique())
            ->pluck('posts.id')
            ->flip();
        $now = now();

        $rows = collect($validated['events'])
            ->filter(fn ($e) => $known->has($e['post_id']))
            ->map(fn ($e) => [
                'user_id' => $request->user()->id,
                'subject_type' => 'post',
                'subject_id' => $e['post_id'],
                'event' => $e['event'],
                'surface' => $e['surface'] ?? null,
                'position' => $e['position'] ?? null,
                'dwell_ms' => $e['dwell_ms'] ?? null,
                'session_id' => $validated['session_id'] ?? null,
                'created_at' => $now,
            ]);

        InteractionEvent::insert($rows->values()->all());

        return response()->noContent();
    }
}
