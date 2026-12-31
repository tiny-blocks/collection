<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;

final readonly class Refined implements Operation
{
    public function __construct(private Closure $predicate, private Closure $transformation)
    {
    }

    public function apply(iterable $elements): Generator
    {
        $predicate = $this->predicate;
        $transformation = $this->transformation;

        foreach ($elements as $key => $value) {
            $transformed = $transformation($value, $key);

            if ($predicate($transformed, $key)) {
                yield $key => $transformed;
            }
        }
    }

    public function collect(iterable $elements): array
    {
        $collected = [];
        $predicate = $this->predicate;
        $transformation = $this->transformation;

        foreach ($elements as $key => $value) {
            $transformed = $transformation($value, $key);

            if ($predicate($transformed, $key)) {
                $collected[$key] = $transformed;
            }
        }

        return $collected;
    }
}
