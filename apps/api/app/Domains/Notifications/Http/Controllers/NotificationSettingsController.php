<?php

namespace App\Domains\Notifications\Http\Controllers;

use App\Domains\Notifications\Models\NotificationSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->present($request->user()->notificationSettings())]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'push_reactions' => ['sometimes', 'boolean'],
            'push_comments' => ['sometimes', 'boolean'],
            'push_replies' => ['sometimes', 'boolean'],
            'push_follows' => ['sometimes', 'boolean'],
            'push_messages' => ['sometimes', 'boolean'],
            'push_mentions' => ['sometimes', 'boolean'],
            'push_clubs' => ['sometimes', 'boolean'],
            'quiet_hours' => ['sometimes', 'boolean'],
            'quiet_start' => ['sometimes', 'integer', 'between:0,23'],
            'quiet_end' => ['sometimes', 'integer', 'between:0,23'],
        ]);

        $settings = $request->user()->notificationPreferences()->firstOrNew();
        $settings->fill($validated)->save();

        return response()->json(['data' => $this->present($settings)]);
    }

    private function present(NotificationSettings $s): array
    {
        return $s->only(['push_reactions', 'push_comments', 'push_replies', 'push_follows', 'push_mentions', 'push_clubs', 'push_messages', 'quiet_hours', 'quiet_start', 'quiet_end']);
    }
}
