<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Elementwise;

use function count;

/**
 * @implements Elementwise<int|string, mixed>
 */
final readonly class Map implements Elementwise
{
    use ElementwiseFusion;

    /**
     * @param array<int|string, Closure> $transformations
     */
    public function __construct(private array $transformations)
    {
    }

    public function apply(iterable $elements): Generator
    {
        if (count($this->transformations) !== 1) {
            return yield from Fused::from(operations: [$this])->apply(elements: $elements);
        }

        $transformation = array_first($this->transformations);

        foreach ($elements as $key => $value) {
            yield $key => $transformation($value, $key);
        }
    }

    public function steps(): array
    {
        $steps = [];

        foreach ($this->transformations as $transformation) {
            $steps[] = [$transformation, false];
        }

        return $steps;
    }

    public function collect(iterable $elements): array
    {
        if (count($this->transformations) !== 1) {
            return Fused::from(operations: [$this])->collect(elements: $elements);
        }

        $collected = [];
        $transformation = array_first($this->transformations);

        foreach ($elements as $key => $value) {
            $collected[$key] = $transformation($value, $key);
        }

        return $collected;
    }
}
