<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Elementwise;

use function array_first;
use function count;

final readonly class Map implements Elementwise
{
    use ElementwiseFusion;

    public function __construct(private array $transformations)
    {
    }

    public function apply(iterable $elements): Generator
    {
        if (count($this->transformations) !== 1) {
            return yield from new ElementwisePass(operations: [$this])->apply(elements: $elements);
        }

        $transformation = array_first($this->transformations);

        foreach ($elements as $key => $value) {
            yield $key => $transformation($value, $key);
        }
    }

    public function selects(): bool
    {
        return false;
    }

    public function collect(iterable $elements): array
    {
        if (count($this->transformations) !== 1) {
            return new ElementwisePass(operations: [$this])->collect(elements: $elements);
        }

        $collected = [];
        $transformation = array_first($this->transformations);

        foreach ($elements as $key => $value) {
            $collected[$key] = $transformation($value, $key);
        }

        return $collected;
    }

    public function closures(): array
    {
        return array_values($this->transformations);
    }
}
