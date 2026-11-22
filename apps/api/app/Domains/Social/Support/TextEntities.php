<?php

namespace App\Domains\Social\Support;

/** Hashtags and @mentions in user text. The apps use the same rules to make them tappable. */
final class TextEntities
{
    public const MAX_HASHTAGS = 10;

    public const MAX_MENTIONS = 10;

    // Letters (with combining tone marks), digits and underscore, not glued to a preceding word.
    private const HASHTAG = '/(?<![\p{L}\p{M}\p{N}_#])#([\p{L}\p{M}\p{N}_]{2,40})/u';

    private const MENTION = '/(?<![\p{L}\p{N}_.@])@([a-z0-9._]{3,30})(?<![._])/i';

    /** @return list<array{tag: string, display: string}> unique by lowercase tag, in order of appearance */
    public static function hashtags(?string $text): array
    {
        preg_match_all(self::HASHTAG, (string) $text, $matches);

        return collect($matches[1])
            ->reject(fn (string $tag) => ctype_digit($tag)) // "#1" is a number, not a tag
            ->map(fn (string $tag) => ['tag' => mb_strtolower($tag), 'display' => $tag])
            ->unique('tag')
            ->take(self::MAX_HASHTAGS)
            ->values()
            ->all();
    }

    /** @return list<string> lowercase usernames */
    public static function mentions(?string $text): array
    {
        preg_match_all(self::MENTION, (string) $text, $matches);

        return collect($matches[1])->map(fn ($u) => strtolower($u))->unique()->take(self::MAX_MENTIONS)->values()->all();
    }
}
