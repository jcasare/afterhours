<?php

namespace App\Domains\Identity\Http\Requests;

use App\Domains\Identity\Enums\Audience;
use App\Domains\Identity\Rules\Username;
use App\Domains\Shared\Enums\Interest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('username')) {
            $this->merge(['username' => strtolower(trim((string) $this->input('username')))]);
        }
    }

    public function rules(): array
    {
        return [
            'username' => ['sometimes', 'required', new Username, Rule::unique('users')->ignore($this->user())],
            'display_name' => ['sometimes', 'required', 'string', 'min:1', 'max:60'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:280'],
            'avatar_media_id' => ['sometimes', 'nullable', 'string', Rule::exists('media', 'id')
                ->where('user_id', $this->user()->id)
                ->where('purpose', 'avatar')],
            'interests' => ['sometimes', 'array', 'max:12'],
            'interests.*' => ['distinct', Rule::enum(Interest::class)],
            'visibility' => ['sometimes', Rule::enum(Audience::class)->except(Audience::Nobody)],
            'allow_messages_from' => ['sometimes', Rule::enum(Audience::class)],
        ];
    }
}
