<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\SessionIssuer;
use App\Domains\Identity\TwoStep;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Second step of a sign-in on an untrusted device. */
class TwoStepChallengeController extends Controller
{
    public function verify(Request $request, TwoStep $twoStep, SessionIssuer $sessions): JsonResponse
    {
        $validated = $request->validate([
            'challenge' => ['required', 'string', 'size:48'],
            'code' => ['required_without:backup_code', 'nullable', 'string', 'digits:6'],
            'backup_code' => ['required_without:code', 'nullable', 'string', 'max:20'],
            'remember_device' => ['boolean'],
        ]);

        ['user' => $user, 'device' => $device] = $twoStep->complete(
            $validated['challenge'],
            $validated['code'] ?? null,
            $validated['backup_code'] ?? null,
        );

        return $sessions->grant($user, false, $device, trust: (bool) ($validated['remember_device'] ?? true));
    }

    public function resend(Request $request, TwoStep $twoStep): JsonResponse
    {
        $validated = $request->validate(['challenge' => ['required', 'string', 'size:48']]);
        $sent = $twoStep->resend($validated['challenge']);

        return response()->json(['data' => ['sent_to' => $sent->target->masked(), 'dev_code' => $sent->forDevelopment()]], 202);
    }
}
