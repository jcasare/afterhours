<?php

namespace App\Domains\Identity;

use App\Domains\Identity\Enums\CodePurpose;
use App\Domains\Identity\Exceptions\CodeCooldown;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Short-lived numeric codes. Only an HMAC of the code is stored, and a code
 * burns after too many wrong guesses.
 */
final class OneTimeCodes
{
    private const TTL_SECONDS = 600;

    private const COOLDOWN_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    public function __construct(private readonly Cache $cache) {}

    public function issue(CodePurpose $purpose, string $subject): string
    {
        $key = $this->key($purpose, $subject);
        $existing = $this->cache->get($key);

        if ($existing && ($wait = $existing['sent_at'] + self::COOLDOWN_SECONDS - now()->getTimestamp()) > 0) {
            throw new CodeCooldown($wait);
        }

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $this->cache->put($key, [
            'hash' => $this->hash($code),
            'attempts' => 0,
            'sent_at' => now()->getTimestamp(),
        ], self::TTL_SECONDS);

        return $code;
    }

    public function verify(CodePurpose $purpose, string $subject, string $code): bool
    {
        $key = $this->key($purpose, $subject);
        $entry = $this->cache->get($key);

        if (! $entry) {
            return false;
        }

        if (hash_equals($entry['hash'], $this->hash($code))) {
            $this->cache->forget($key);

            return true;
        }

        $entry['attempts']++;
        $entry['attempts'] >= self::MAX_ATTEMPTS
            ? $this->cache->forget($key)
            : $this->cache->put($key, $entry, self::TTL_SECONDS);

        return false;
    }

    private function key(CodePurpose $purpose, string $subject): string
    {
        return "otp:{$purpose->value}:".hash('sha256', $subject);
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }
}
