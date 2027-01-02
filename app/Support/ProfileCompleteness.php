<?php

namespace App\Support;

final class ProfileCompleteness
{
    /**
     * @param  array<string, bool>  $checks  Label of each profile part, and whether it is filled in.
     * @return array{percent: int, missing: list<string>}
     */
    public static function score(array $checks): array
    {
        $done = count(array_filter($checks));

        return [
            'percent' => $checks === [] ? 0 : (int) round($done / count($checks) * 100),
            'missing' => array_keys(array_filter($checks, fn (bool $filled) => ! $filled)),
        ];
    }
}
