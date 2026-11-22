<?php

namespace App\Domains\Identity\Http\Requests;

class VerifySignInCodeRequest extends SignInCodeRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'code' => ['required', 'string', 'digits:6'],
            'device_name' => ['required', 'string', 'max:100'],
            'device_id' => ['nullable', 'string', 'max:64'],
        ];
    }
}
