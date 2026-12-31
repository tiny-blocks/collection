<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Elementwise;

use function count;

final readonly class Filter implements Elementwise
{
    use ElementwiseFusion;

    public function __construct(private array $predicates)
    {
    }

    public function apply(iterable $elements): Generator
    {
        $predicates = $this->closures();

        if (count($predicates) !== 1) {
            return yield from new ElementwisePass(operations: [$this])->apply(elements: $elements);
        }

        $predicate = $predicates[0];

        foreach ($elements as $key => $value) {
            if ($predicate($value, $key)) {
                yield $key => $value;
            }
        }
    }

    public function selects(): bool
    {
        return true;
    }

    public function collect(iterable $elements): array
    {
        $predicates = $this->closures();

        if (count($predicates) !== 1) {
            return new ElementwisePass(operations: [$this])->collect(elements: $elements);
        }

        $collected = [];
        $predicate = $predicates[0];

        foreach ($elements as $key => $value) {
            if ($predicate($value, $key)) {
                $collected[$key] = $value;
            }
        }

        return $collected;
    }

    public function closures(): array
    {
        $given = array_values(array_filter($this->predicates));

        return $given === [] ? [static fn(mixed $value, mixed $key): bool => (bool)$value] : $given;
    }
}
