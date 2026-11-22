<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Campus\Actions\AttachCampusFromEmail;
use App\Domains\Identity\CodeDispatcher;
use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\CodePurpose;
use App\Domains\Identity\Http\Resources\MeResource;
use App\Domains\Identity\OneTimeCodes;
use App\Domains\Identity\Support\DeliveryTarget;
use App\Domains\Identity\Support\PhoneNumber;
use App\Domains\Identity\Support\SentCode;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Recovery contacts: a second email or phone that can sign in and receive 2-step codes. */
class ContactController extends Controller
{
    public function store(Request $request, OneTimeCodes $codes, CodeDispatcher $dispatcher): JsonResponse
    {
        [$channel, $address] = $this->contact($request);
        $user = $request->user();

        $code = $codes->issue(CodePurpose::AddContact, "{$user->id}:{$channel->value}:{$address}");
        $dispatcher->send($channel, $address, $code);
        $sent = new SentCode(new DeliveryTarget($channel, $address), $code);

        return response()->json(['data' => ['sent_to' => $sent->target->masked(), 'dev_code' => $sent->forDevelopment()]], 202);
    }

    public function verify(Request $request, OneTimeCodes $codes, AttachCampusFromEmail $attachCampus): MeResource
    {
        [$channel, $address] = $this->contact($request);
        $request->validate(['code' => ['required', 'string', 'digits:6']]);
        $user = $request->user();

        if (! $codes->verify(CodePurpose::AddContact, "{$user->id}:{$channel->value}:{$address}", $request->string('code')->value())) {
            throw ValidationException::withMessages(['code' => 'That code is wrong or has expired.']);
        }

        $user->forceFill($channel === CodeChannel::Email
            ? ['email' => $address, 'email_verified_at' => now()]
            : ['phone' => $address, 'phone_verified_at' => now()])->save();

        if ($channel === CodeChannel::Email && ! $user->isCampusVerified()) {
            $attachCampus($user, $address);
        }

        return new MeResource($user->refresh());
    }

    public function destroy(Request $request, string $channel): MeResource
    {
        $user = $request->user();
        $channel = CodeChannel::tryFrom($channel);
        abort_unless(in_array($channel, [CodeChannel::Email, CodeChannel::Phone], true), 404);

        if ($user->two_step_enabled_at) {
            throw ValidationException::withMessages(['channel' => 'Turn off 2-step verification before removing a contact.']);
        }

        $remaining = $channel === CodeChannel::Email ? $user->phone_verified_at : $user->email_verified_at;
        if (! $remaining) {
            throw ValidationException::withMessages(['channel' => 'You need at least one way to sign in.']);
        }

        $user->forceFill($channel === CodeChannel::Email
            ? ['email' => null, 'email_verified_at' => null]
            : ['phone' => null, 'phone_verified_at' => null])->save();

        return new MeResource($user->refresh());
    }

    /** @return array{0: CodeChannel, 1: string} normalised, valid and not used by another account */
    private function contact(Request $request): array
    {
        $request->validate([
            'channel' => ['required', Rule::in(['email', 'phone'])],
            'identifier' => ['required', 'string', 'max:255'],
        ]);

        $channel = CodeChannel::from($request->input('channel'));
        $raw = trim((string) $request->input('identifier'));
        $address = $channel === CodeChannel::Phone ? PhoneNumber::normalize($raw) : strtolower($raw);

        $valid = $channel === CodeChannel::Phone
            ? $address !== null && PhoneNumber::isAllowedDestination($address)
            : filter_var($address, FILTER_VALIDATE_EMAIL) !== false;

        if (! $valid) {
            throw ValidationException::withMessages(['identifier' => $channel === CodeChannel::Phone ? 'Enter a valid Ghana phone number.' : 'Enter a valid email address.']);
        }

        $column = $channel->value;
        if (User::where($column, $address)->where('id', '!=', $request->user()->id)->exists()) {
            throw ValidationException::withMessages(['identifier' => "That {$column} is already linked to another account."]);
        }

        return [$channel, $address];
    }
}
