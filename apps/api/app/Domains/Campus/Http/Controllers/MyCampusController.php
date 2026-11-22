<?php

namespace App\Domains\Campus\Http\Controllers;

use App\Domains\Campus\Actions\ConfirmCampusEmail;
use App\Domains\Campus\Actions\RequestCampusEmailCode;
use App\Domains\Campus\Actions\SelectCampus;
use App\Domains\Campus\Http\Requests\CampusEmailRequest;
use App\Domains\Campus\Models\Campus;
use App\Domains\Identity\Http\Resources\MeResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MyCampusController extends Controller
{
    public function update(Request $request, SelectCampus $select): MeResource
    {
        $validated = $request->validate([
            'campus_id' => ['required', 'string', Rule::exists('campuses', 'id')->where('is_active', true)],
        ]);

        $select($request->user(), Campus::findOrFail($validated['campus_id']));

        return new MeResource($request->user()->refresh());
    }

    public function requestEmailCode(CampusEmailRequest $request, RequestCampusEmailCode $requestCode): JsonResponse
    {
        [$campus, $sent] = $requestCode($request->user(), $request->string('email')->value());

        return response()->json([
            'message' => "Code sent. Check your {$campus->short_name} inbox.",
            'data' => ['dev_code' => $sent->forDevelopment()],
        ], 202);
    }

    public function verifyEmail(CampusEmailRequest $request, ConfirmCampusEmail $confirm): MeResource
    {
        $confirm($request->user(), $request->string('email')->value(), $request->string('code')->value());

        return new MeResource($request->user()->refresh());
    }
}
