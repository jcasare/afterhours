<?php

namespace App\Domains\Identity;

use App\Domains\Identity\Enums\CodeChannel;
use App\Domains\Identity\Enums\CodePurpose;
use App\Domains\Identity\Support\DeliveryTarget;
use App\Domains\Identity\Support\SentCode;
use App\Models\User;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Student 2-step verification. A sign-in on an untrusted device must also prove control of the
 * account's other contact (or use a backup code), which defeats SIM swaps and stolen inboxes.
 */
final class TwoStep
{
    private const CHALLENGE_TTL = 600;

    private const BACKUP_CODES = 10;

    public function __construct(
        private readonly Cache $cache,
        private readonly OneTimeCodes $codes,
        private readonly CodeDispatcher $dispatcher,
    ) {}

    public function canEnable(User $user): bool
    {
        return $user->email_verified_at !== null && $user->phone_verified_at !== null;
    }

    /** The contact the student did not just use: phone after email or a provider, email after phone. */
    public function secondContact(User $user, CodeChannel $usedForSignIn): DeliveryTarget
    {
        return $usedForSignIn === CodeChannel::Phone
            ? new DeliveryTarget(CodeChannel::Email, $user->email)
            : new DeliveryTarget(CodeChannel::Phone, $user->phone);
    }

    /** @return array{challenge: string, sent: SentCode} */
    public function startChallenge(User $user, CodeChannel $usedForSignIn, array $device): array
    {
        $challenge = Str::random(48);
        $target = $this->secondContact($user, $usedForSignIn);

        $this->cache->put($this->key($challenge), [
            'user_id' => $user->id,
            'used' => $usedForSignIn->value,
            'device' => $device,
        ], self::CHALLENGE_TTL);

        return ['challenge' => $challenge, 'sent' => $this->sendCode($user, $target)];
    }

    public function resend(string $challenge): SentCode
    {
        $pending = $this->pending($challenge);
        $user = User::findOrFail($pending['user_id']);

        return $this->sendCode($user, $this->secondContact($user, CodeChannel::from($pending['used'])));
    }

    /**
     * @return array{user: User, device: array{id: ?string, name: string}}
     *
     * @throws ValidationException
     */
    public function complete(string $challenge, ?string $code, ?string $backupCode): array
    {
        $pending = $this->pending($challenge);
        $user = User::findOrFail($pending['user_id']);

        $passed = $code !== null
            ? $this->codes->verify(CodePurpose::TwoStep, $user->id, $code)
            : ($backupCode !== null && $this->consumeBackupCode($user, $backupCode));

        if (! $passed) {
            throw ValidationException::withMessages([$code !== null ? 'code' : 'backup_code' => 'That code is wrong or has expired.']);
        }

        $this->cache->forget($this->key($challenge));

        return ['user' => $user, 'device' => $pending['device']];
    }

    /** @return list<string> plain codes, shown once */
    public function generateBackupCodes(User $user): array
    {
        $plain = collect(range(1, self::BACKUP_CODES))
            ->map(fn () => Str::lower(Str::random(4).'-'.Str::random(4)))
            ->all();

        $user->forceFill(['two_step_backup_codes' => array_map($this->hashBackup(...), $plain)])->save();

        return $plain;
    }

    public function consumeBackupCode(User $user, string $code): bool
    {
        $hash = $this->hashBackup($code);
        $stored = $user->two_step_backup_codes ?? [];

        if (! in_array($hash, $stored, true)) {
            return false;
        }

        $user->forceFill(['two_step_backup_codes' => array_values(array_diff($stored, [$hash]))])->save();

        return true;
    }

    private function sendCode(User $user, DeliveryTarget $target): SentCode
    {
        $code = $this->codes->issue(CodePurpose::TwoStep, $user->id);
        $this->dispatcher->send($target->channel, $target->address, $code);

        return new SentCode($target, $code);
    }

    private function pending(string $challenge): array
    {
        return $this->cache->get($this->key($challenge))
            ?? throw ValidationException::withMessages(['challenge' => 'This sign-in expired. Start again.']);
    }

    private function key(string $challenge): string
    {
        return 'two-step:'.hash('sha256', $challenge);
    }

    private function hashBackup(string $code): string
    {
        return hash_hmac('sha256', Str::lower(trim(str_replace(' ', '', $code))), config('app.key'));
    }
}
