<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\RequestSignInCode;
use App\Domains\Identity\Actions\SignInWithCode;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Http\Requests\SignInCodeRequest;
use App\Domains\Identity\Http\Requests\VerifySignInCodeRequest;
use App\Domains\Identity\SessionIssuer;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SignInCodeController extends Controller
{
    public function store(SignInCodeRequest $request, RequestSignInCode $requestCode): JsonResponse
    {
        $sent = $requestCode($request->channel(), $request->identifier());

        return response()->json([
            'message' => 'If that address can receive codes, one is on its way.',
            // Only usernames get a hint; for email and phone the client already knows the destination.
            'data' => [
                'sent_to' => $request->channel() === CodeChannel::Username ? $sent->target->masked() : null,
                'dev_code' => $sent->forDevelopment(),
            ],
        ], 202);
    }

    public function verify(VerifySignInCodeRequest $request, SignInWithCode $signIn, SessionIssuer $sessions): JsonResponse
    {
        [$user, $isNew, $usedChannel] = $signIn($request->channel(), $request->identifier(), $request->string('code')->value());

        return $sessions->respond($user, $isNew, $usedChannel, [
            'id' => $request->input('device_id'),
            'name' => $request->string('device_name')->value(),
        ]);
    }
}
