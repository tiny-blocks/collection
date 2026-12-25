<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Ranking;

final class NaturalOrder
{
    private function __construct()
    {
    }

    public static function isTotalFor(array $values): bool
    {
        foreach ($values as $value) {
            if (!is_scalar(($value ?? '')) || (is_float($value) && is_nan($value))) {
                return false;
            }
        }

        return true;
    }
}
