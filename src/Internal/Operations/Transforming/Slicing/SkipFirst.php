<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Slicing;

use Generator;

final readonly class SkipFirst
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
        $position = 0;

        foreach ($elements as $key => $value) {
            if ($position++ >= $this->count) {
                yield $key => $value;
            }
        }
    }
}
