<?php

namespace App\Domains\Social\Http\Requests;

use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Enums\PostType;
use App\Domains\Social\Models\Post;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('create', Post::class);
    }

    protected function prepareForValidation(): void
    {
        $body = trim((string) $this->input('body'));
        $this->merge(['body' => $body === '' ? null : $body]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PostType::class)],
            'audience' => ['required', Rule::enum(PostAudience::class)],
            'body' => ['nullable', 'string', 'max:2000', Rule::requiredIf(fn () => $this->input('type') !== PostType::Media->value)],
            'media_ids' => ['array', 'max:4', Rule::requiredIf(fn () => $this->input('type') === PostType::Media->value)],
            'media_ids.*' => ['string', 'distinct'],
            'anonymous' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'Write something first.',
            'media_ids.required' => 'Add at least one photo.',
        ];
    }
}
