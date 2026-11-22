<?php

namespace App\Domains\Campus\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CampusEmailRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        $rules = ['email' => ['required', 'email', 'max:255']];

        return $this->routeIs('*.verify')
            ? $rules + ['code' => ['required', 'string', 'digits:6']]
            : $rules;
    }
}
