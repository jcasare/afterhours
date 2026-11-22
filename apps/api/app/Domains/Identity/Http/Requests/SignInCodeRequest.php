<?php

namespace App\Domains\Identity\Http\Requests;

use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Shared by code request and code verification: a channel plus an email or phone. */
class SignInCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::enum(CodeChannel::class)],
            'identifier' => ['required', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $valid = match ($this->channel()) {
                CodeChannel::Email => filter_var($this->identifier(), FILTER_VALIDATE_EMAIL) !== false,
                CodeChannel::Phone => $this->identifier() !== null && PhoneNumber::isAllowedDestination($this->identifier()),
                CodeChannel::Username => preg_match('/^[a-z0-9._]{3,30}$/', (string) $this->identifier()) === 1,
            };

            if (! $valid) {
                $validator->errors()->add('identifier', match ($this->channel()) {
                    CodeChannel::Phone => 'Enter a valid Ghana phone number.',
                    CodeChannel::Email => 'Enter a valid email address.',
                    CodeChannel::Username => 'Enter a valid username.',
                });
            }
        }];
    }

    public function channel(): CodeChannel
    {
        return CodeChannel::from($this->input('channel'));
    }

    /** Normalised identifier: lowercase email or username, or E.164 phone (null if the phone is invalid). */
    public function identifier(): ?string
    {
        $raw = trim((string) $this->input('identifier'));

        return $this->channel() === CodeChannel::Phone
            ? PhoneNumber::normalize($raw)
            : strtolower(ltrim($raw, '@'));
    }
}
