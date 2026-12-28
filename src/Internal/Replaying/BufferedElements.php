<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Replaying;

use Generator;
use IteratorAggregate;

/**
 * @implements IteratorAggregate<int|string, mixed>
 */
final readonly class BufferedElements implements IteratorAggregate
{
    public function __construct(private int $start, private GeneratorBuffer $buffer)
    {
    }

    public function getIterator(): Generator
    {
        for ($position = $this->start; $this->buffer->reaches(position: $position); $position++) {
            yield $this->buffer->keyAt(position: $position) => $this->buffer->valueAt(position: $position);
        }

        return $this->buffer->outcome();
    }
}
