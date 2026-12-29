<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Elementwise;

use function count;
use function is_null;

/**
 * @implements Elementwise<int|string, mixed>
 */
final readonly class Filter implements Elementwise
{
    use ElementwiseFusion;

    /**
     * @param array<int|string, Closure|null> $predicates
     */
    public function __construct(private array $predicates)
    {
    }

    public function apply(iterable $elements): Generator
    {
        $steps = $this->steps();

        if (count($steps) !== 1) {
            return yield from Fused::from(operations: [$this])->apply(elements: $elements);
        }

        $predicate = $steps[0][0];

        foreach ($elements as $key => $value) {
            if ($predicate($value, $key)) {
                yield $key => $value;
            }
        }
    }

    public function steps(): array
    {
        $steps = [];

        foreach ($this->predicates as $predicate) {
            if (!is_null($predicate)) {
                $steps[] = [$predicate, true];
            }
        }

        return $steps === [] ? [[static fn(mixed $value, mixed $key): bool => (bool)$value, true]] : $steps;
    }

    public function collect(iterable $elements): array
    {
        $steps = $this->steps();

        if (count($steps) !== 1) {
            return Fused::from(operations: [$this])->collect(elements: $elements);
        }

        $collected = [];
        $predicate = $steps[0][0];

        foreach ($elements as $key => $value) {
            if ($predicate($value, $key)) {
                $collected[$key] = $value;
            }
        }

        return $collected;
    }
}
