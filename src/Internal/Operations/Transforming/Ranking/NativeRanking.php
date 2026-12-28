<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Ranking;

use DateTimeInterface;

final readonly class NativeRanking implements Ranking
{
    public static function isTotalFor(array $values): bool
    {
        foreach ($values as $value) {
            $isOrdered = match (true) {
                is_float($value)                    => !is_nan($value),
                $value instanceof DateTimeInterface => true,
                default                             => is_scalar(($value ?? ''))
            };

            if (!$isOrdered) {
                return false;
            }
        }

        return true;
    }

    public function ascending(array $values): array
    {
        asort($values);

        return $values;
    }

    public function descending(array $values): array
    {
        arsort($values);

        return $values;
    }
}
