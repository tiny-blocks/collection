<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Transforming\Slicing\SkipFirst;

use function is_array;

final class Position
{
    private function __construct()
    {
    }

    public static function at(int $index, array|Generator $elements, mixed $defaultValueIfNotFound): mixed
    {
        if ($index < 0) {
            return $defaultValueIfNotFound;
        }

        return is_array($elements)
            ? Position::last(
                elements: array_slice($elements, $index, 1),
                defaultValueIfNotFound: $defaultValueIfNotFound
            )
            : Position::first(
                elements: new SkipFirst(count: $index)->apply(elements: $elements),
                defaultValueIfNotFound: $defaultValueIfNotFound
            );
    }

    public static function last(array|Generator $elements, mixed $defaultValueIfNotFound): mixed
    {
        if ($elements === []) {
            return $defaultValueIfNotFound;
        }

        return is_array($elements)
            ? array_last($elements)
            : StreamedTail::of(elements: $elements, defaultValueIfNotFound: $defaultValueIfNotFound);
    }

    public static function first(array|Generator $elements, mixed $defaultValueIfNotFound): mixed
    {
        foreach ($elements as $element) {
            return $element;
        }

        return $defaultValueIfNotFound;
    }
}
