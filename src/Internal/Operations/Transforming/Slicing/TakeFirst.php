<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Slicing;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * @implements Operation<int|string, mixed>
 */
final readonly class TakeFirst implements Operation
{
    public function __construct(private int $count)
    {
    }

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
