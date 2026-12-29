<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use Generator;
use TinyBlocks\Collection\Collection;

/**
 * @extends Collection<string>
 */
final class Echoes extends Collection
{
    public function getIterator(): Generator
    {
        foreach (parent::getIterator() as $sound) {
            yield $sound;
            yield $sound;
        }
    }
}
