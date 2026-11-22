<?php

namespace App\Domains\Clubs\Enums;

enum ClubRole: string
{
    case Founder = 'founder';
    case President = 'president';
    case Admin = 'admin';
    case Moderator = 'moderator';
    case Member = 'member';

    public function rank(): int
    {
        return match ($this) {
            self::Founder => 5,
            self::President => 4,
            self::Admin => 3,
            self::Moderator => 2,
            self::Member => 1,
        };
    }

    public function atLeast(self $role): bool
    {
        return $this->rank() >= $role->rank();
    }

    public function outranks(self $role): bool
    {
        return $this->rank() > $role->rank();
    }

    /** Highest first, for member lists. */
    public static function orderSql(string $column = 'club_memberships.role'): string
    {
        $cases = collect(self::cases())->map(fn (self $r) => "when '{$r->value}' then {$r->rank()}")->implode(' ');

        return "case {$column} {$cases} else 0 end desc";
    }
}
