<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Ranking;

use BackedEnum;

final readonly class EnumRanking implements Ranking
{
    public function ascending(array $values): array
    {
        $backing = array_map(static fn(BackedEnum $case): int|string => $case->value, $values);
        asort($backing);

        return array_replace($backing, $values);
    }

    public function descending(array $values): array
    {
        $backing = array_map(static fn(BackedEnum $case): int|string => $case->value, $values);
        arsort($backing);

        return array_replace($backing, $values);
    }
}
