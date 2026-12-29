<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Values;

/**
 * @implements Bulk<int|string, mixed>
 */
final readonly class DiscardKeys implements Bulk
{
    public function apply(iterable $elements): Generator
    {
        foreach ($elements as $value) {
            yield $value;
        }
    }

    public function collect(iterable $elements): array
    {
        return Values::of(elements: $elements);
    }
}
