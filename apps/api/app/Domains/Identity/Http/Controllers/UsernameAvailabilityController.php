<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Rules\Username;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class UsernameAvailabilityController extends Controller
{
    public function __invoke(string $username): JsonResponse
    {
        $username = strtolower($username);
        $validator = Validator::make(['username' => $username], ['username' => [new Username]]);

        return response()->json(['data' => [
            'username' => $username,
            'available' => $validator->passes() && ! User::where('username', $username)->exists(),
            'reason' => $validator->errors()->first('username') ?: null,
        ]]);
    }
}
