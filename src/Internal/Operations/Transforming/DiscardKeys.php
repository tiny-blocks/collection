<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Collecting;

/**
 * @implements Collecting<int|string, mixed>
 */
final readonly class DiscardKeys implements Collecting
{
    public function apply(iterable $elements): Generator
    {
        foreach ($elements as $value) {
            yield $value;
        }
    }

    public function collect(iterable $elements): array
    {
        return iterator_to_array($elements, false);
    }
}
