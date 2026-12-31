<?php

namespace App\Support;

final class LikePattern
{
    /**
     * A "contains" pattern that treats % and _ in the term as ordinary characters.
     * Use it with: column like ? escape '!'
     */
    public static function contains(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }
}
