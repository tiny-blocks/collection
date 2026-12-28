<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use ArrayIterator;
use TinyBlocks\Collection\Collection;
use Traversable;

/**
 * @extends Collection<int>
 */
final class Countdown extends Collection
{
    public function getIterator(): Traversable
    {
        return new ArrayIterator(array_reverse(array_values($this->elements())));
    }
}
