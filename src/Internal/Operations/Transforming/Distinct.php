<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Comparing\Occurrences;
use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * @implements Operation<int|string, mixed>
 */
final readonly class Distinct implements Operation
{
    public function apply(iterable $elements): Generator
    {
        $occurrences = new Occurrences();

        foreach ($elements as $key => $value) {
            if ($occurrences->isFirst(element: $value)) {
                yield $key => $value;
            }
        }
    }

    public function collect(iterable $elements): array
    {
        return iterator_to_array($this->apply(elements: $elements));
    }
}
