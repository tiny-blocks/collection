<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use Generator;

use function count;
use function is_array;

final class Size
{
    private function __construct()
    {
    }

    /**
     * @param array<int|string, mixed>|Generator<int|string, mixed> $elements
     */
    public static function of(array|Generator $elements): int
    {
        return is_array($elements) ? count($elements) : iterator_count($elements);
    }

    /**
     * @param array<int|string, mixed>|Generator<int|string, mixed> $elements
     */
    public static function isZero(array|Generator $elements): bool
    {
        return is_array($elements) ? $elements === [] : !$elements->valid();
    }
}
