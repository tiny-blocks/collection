<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Ranking;

/**
 * Orders values, keeping each one under its key and equal values in their original order.
 */
interface Ranking
{
    /**
     * Returns the values from the lowest to the highest.
     *
     * @param array<int|string, mixed> $values The values to order.
     * @return array<int|string, mixed> The ordered values.
     */
    public function ascending(array $values): array;

    /**
     * Returns the values from the highest to the lowest.
     *
     * @param array<int|string, mixed> $values The values to order.
     * @return array<int|string, mixed> The ordered values.
     */
    public function descending(array $values): array;
}
