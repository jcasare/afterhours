<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\CodeDispatcher;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\CodePurpose;
use App\Domains\Identity\Http\Resources\MeResource;
use App\Domains\Identity\OneTimeCodes;
use App\Domains\Identity\Support\DeliveryTarget;
use App\Domains\Identity\Support\SentCode;
use App\Domains\Identity\TwoStep;
use App\Http\Controllers\Controller;
use App\Models\PersonalAccessToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoStepSettingsController extends Controller
{
    /** Turning it on trusts the current device and returns backup codes, shown once. */
    public function enable(Request $request, TwoStep $twoStep): JsonResponse
    {
        $user = $request->user();

        if (! $twoStep->canEnable($user)) {
            throw ValidationException::withMessages(['two_step' => 'Add both a phone number and an email first, so there is always a second way in.']);
        }

        $user->forceFill(['two_step_enabled_at' => $user->two_step_enabled_at ?? now()])->save();
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->device?->forceFill(['trusted_at' => now()])->save();
        }

        return response()->json(['data' => ['backup_codes' => $twoStep->generateBackupCodes($user), 'user' => new MeResource($user->refresh())]]);
    }

    public function regenerate(Request $request, TwoStep $twoStep): JsonResponse
    {
        abort_unless($request->user()->two_step_enabled_at, 422, '2-step verification is off.');

        return response()->json(['data' => ['backup_codes' => $twoStep->generateBackupCodes($request->user())]]);
    }

    /** Turning it off needs a fresh code (or a backup code), so a borrowed unlocked phone cannot do it. */
    public function sendDisableCode(Request $request, OneTimeCodes $codes, CodeDispatcher $dispatcher): JsonResponse
    {
        $user = $request->user();
        $target = $user->phone_verified_at
            ? new DeliveryTarget(CodeChannel::Phone, $user->phone)
            : new DeliveryTarget(CodeChannel::Email, $user->email);

        $code = $codes->issue(CodePurpose::DisableTwoStep, $user->id);
        $dispatcher->send($target->channel, $target->address, $code);
        $sent = new SentCode($target, $code);

        return response()->json(['data' => ['sent_to' => $target->masked(), 'dev_code' => $sent->forDevelopment()]], 202);
    }

    public function disable(Request $request, OneTimeCodes $codes, TwoStep $twoStep): MeResource
    {
        $validated = $request->validate([
            'code' => ['required_without:backup_code', 'nullable', 'string', 'digits:6'],
            'backup_code' => ['required_without:code', 'nullable', 'string', 'max:20'],
        ]);
        $user = $request->user();

        $passed = isset($validated['code'])
            ? $codes->verify(CodePurpose::DisableTwoStep, $user->id, $validated['code'])
            : $twoStep->consumeBackupCode($user, $validated['backup_code']);

        if (! $passed) {
            throw ValidationException::withMessages(['code' => 'That code is wrong or has expired.']);
        }

        $user->forceFill(['two_step_enabled_at' => null, 'two_step_backup_codes' => null])->save();

        return new MeResource($user->refresh());
    }
}
