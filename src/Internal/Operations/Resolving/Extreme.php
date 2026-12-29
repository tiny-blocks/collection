<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use Closure;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\NaturalOrder;
use TinyBlocks\Collection\Internal\Operations\Values;

use function is_null;

final class Extreme
{
    private const int LOWER = -1;
    private const int HIGHER = 1;

    private function __construct()
    {
    }

    /**
     * @param iterable<int|string, mixed> $elements
     * @param (Closure(mixed, mixed): int)|null $comparator
     */
    public static function lowest(iterable $elements, ?Closure $comparator, mixed $defaultValueIfNotFound): mixed
    {
        return Extreme::towards(
            elements: $elements,
            direction: self::LOWER,
            comparator: $comparator,
            defaultValueIfNotFound: $defaultValueIfNotFound
        );
    }

    /**
     * @param iterable<int|string, mixed> $elements
     * @param (Closure(mixed, mixed): int)|null $comparator
     */
    public static function highest(iterable $elements, ?Closure $comparator, mixed $defaultValueIfNotFound): mixed
    {
        return Extreme::towards(
            elements: $elements,
            direction: self::HIGHER,
            comparator: $comparator,
            defaultValueIfNotFound: $defaultValueIfNotFound
        );
    }

    /**
     * @param iterable<int|string, mixed> $elements
     * @param (Closure(mixed, mixed): int)|null $comparator
     */
    private static function towards(
        iterable $elements,
        int $direction,
        ?Closure $comparator,
        mixed $defaultValueIfNotFound
    ): mixed {
        $values = is_null($comparator) ? Values::of(elements: $elements) : $elements;
        $compare = ($comparator ?? NaturalOrder::of(values: $values)->comparator());
        $isFound = false;
        $extreme = $defaultValueIfNotFound;

        foreach ($values as $value) {
            if (!$isFound || ($compare($value, $extreme) <=> 0) === $direction) {
                $extreme = $value;
                $isFound = true;
            }
        }

        return $extreme;
    }
}
