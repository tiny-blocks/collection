<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Collecting;

final readonly class Map implements Collecting
{
    private function __construct(private Closure $transformation)
    {
    }

    public static function using(Closure ...$transformations): Map
    {
        $first = $transformations === []
            ? static fn(mixed $value, mixed $key): mixed => $value
            : array_shift($transformations);

        return new Map(transformation: $transformations === [] ? $first : array_reduce(
            $transformations,
            static fn(Closure $carry, Closure $transformation): Closure
                => static fn(mixed $value, mixed $key): mixed => $transformation($carry($value, $key), $key),
            $first
        ));
    }

    public function apply(iterable $elements): Generator
    {
        $transformation = $this->transformation;

        foreach ($elements as $key => $value) {
            yield $key => $transformation($value, $key);
        }
    }

    public function collect(iterable $elements): array
    {
        $collected = [];
        $transformation = $this->transformation;

        foreach ($elements as $key => $value) {
            $collected[$key] = $transformation($value, $key);
        }

        return $collected;
    }
}
