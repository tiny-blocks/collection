<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Replaying;

use Generator;
use IteratorAggregate;

final readonly class BufferedElements implements IteratorAggregate
{
    public function __construct(private GeneratorBuffer $buffer)
    {
    }

    public function getIterator(): Generator
    {
        for ($position = 0; $this->buffer->reaches(position: $position); $position++) {
            yield $this->buffer->keyAt(position: $position) => $this->buffer->valueAt(position: $position);
        }

        return $this->buffer->outcome();
    }
}
