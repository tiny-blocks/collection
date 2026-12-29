<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Slicing;

use Generator;

final readonly class TakeFirst
{
    public function __construct(private int $count)
    {
    }

    /**
     * @param iterable<int|string, mixed> $elements
     * @return Generator<int|string, mixed>
     */
    public function apply(iterable $elements): Generator
    {
        $taken = 0;

        foreach ($elements as $key => $value) {
            yield $key => $value;

            if (++$taken === $this->count) {
                return;
            }
        }
    }
}
