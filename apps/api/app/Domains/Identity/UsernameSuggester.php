<?php

namespace App\Domains\Identity;

use App\Domains\Identity\Rules\Username;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Snapchat-style handle ideas, built from a name and checked for availability in one query. */
final class UsernameSuggester
{
    private const ADJECTIVES = ['after', 'late', 'neon', 'lowkey', 'golden', 'midnight', 'cosmic', 'chill', 'bold', 'lit'];

    private const NOUNS = ['owl', 'wave', 'moon', 'star', 'vibe', 'fox', 'kente', 'jollof', 'chale', 'tro'];

    /** @return list<string> */
    public function suggest(?string $seed, int $count = 6): array
    {
        $base = $this->base($seed);
        $candidates = collect($base ? $this->fromName($base) : [])
            ->merge($this->random(12))
            ->unique()
            ->filter(fn (string $handle) => Validator::make(['u' => $handle], ['u' => [new Username]])->passes())
            ->values();

        $taken = User::whereIn('username', $candidates)->pluck('username')->all();

        return $candidates->reject(fn ($handle) => in_array($handle, $taken, true))->take($count)->values()->all();
    }

    private function base(?string $seed): ?string
    {
        $first = Str::of((string) $seed)->before('@')->ascii()->lower()->explode(' ')->first();
        $clean = preg_replace('/[^a-z0-9]/', '', (string) $first);

        return strlen($clean) >= 2 ? substr($clean, 0, 18) : null;
    }

    /** @return list<string> */
    private function fromName(string $base): array
    {
        $pick = fn (array $words) => $words[array_rand($words)];

        return [
            $base,
            "{$base}.after",
            "{$base}_".random_int(10, 99),
            $pick(self::ADJECTIVES).".{$base}",
            "{$base}.".$pick(self::NOUNS),
            "{$base}".random_int(100, 999),
            "the.{$base}",
        ];
    }

    /** @return list<string> */
    private function random(int $count): array
    {
        return collect(range(1, $count))
            ->map(fn () => self::ADJECTIVES[array_rand(self::ADJECTIVES)].'.'.self::NOUNS[array_rand(self::NOUNS)].random_int(1, 99))
            ->all();
    }
}
