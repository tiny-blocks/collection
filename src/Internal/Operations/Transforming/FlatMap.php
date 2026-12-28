<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Collecting;

final readonly class FlatMap implements Collecting
{
    public static function oneLevel(): FlatMap
    {
        return new FlatMap();
    }

    public function apply(iterable $elements): Generator
    {
        foreach ($elements as $element) {
            foreach ((is_iterable($element) ? $element : [$element]) as $nested) {
                yield $nested;
            }
        }
    }

    public function collect(iterable $elements): array
    {
        $collected = [];

        foreach ($elements as $element) {
            foreach ((is_iterable($element) ? $element : [$element]) as $nested) {
                $collected[] = $nested;
            }
        }

        return $collected;
    }
}
