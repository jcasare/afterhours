<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Http\Requests\UpdateMeRequest;
use App\Domains\Identity\Http\Resources\MeResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MeController extends Controller
{
    public function show(Request $request): MeResource
    {
        return new MeResource($request->user());
    }

    public function update(UpdateMeRequest $request): MeResource
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $user->update(Arr::only($data, ['username', 'display_name']));
            $user->profile->update(Arr::only($data, ['bio', 'avatar_media_id', 'interests', 'visibility', 'allow_messages_from']));
        });

        return new MeResource($user->refresh());
    }
}
