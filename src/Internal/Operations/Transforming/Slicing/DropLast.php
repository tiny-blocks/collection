<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Slicing;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * @implements Operation<int|string, mixed>
 */
final readonly class DropLast implements Operation
{
    public function __construct(private int $count)
    {
    }

    public function apply(iterable $elements): Generator
    {
        $keys = [];
        $values = [];
        $position = 0;

        foreach ($elements as $key => $value) {
            $slot = ($position % $this->count);

            if ($position >= $this->count) {
                yield $keys[$slot] => $values[$slot];
            }

            $keys[$slot] = $key;
            $values[$slot] = $value;
            $position++;
        }
    }
}
