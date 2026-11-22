<?php

namespace App\Domains\Social\Http\Controllers;

use App\Domains\Social\Actions\SetReaction;
use App\Domains\Social\Enums\ReactionType;
use App\Domains\Social\Models\Post;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReactionController extends Controller
{
    public function update(Request $request, Post $post, SetReaction $react): JsonResponse
    {
        $this->authorize('view', $post);
        $validated = $request->validate(['type' => ['required', Rule::enum(ReactionType::class)]]);

        $react($request->user(), $post, ReactionType::from($validated['type']));

        return $this->state($post, $validated['type']);
    }

    public function destroy(Request $request, Post $post, SetReaction $react): JsonResponse
    {
        $this->authorize('view', $post);
        $react($request->user(), $post, null);

        return $this->state($post, null);
    }

    private function state(Post $post, ?string $reaction): JsonResponse
    {
        return response()->json(['data' => ['reaction' => $reaction, 'reactions' => $post->refresh()->reactions_count]]);
    }
}
