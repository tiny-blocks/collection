<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use ArrayIterator;
use TinyBlocks\Collection\KeyPreservation;
use Traversable;

final class Serialization
{
    private function __construct()
    {
    }

    public static function sourceOf(
        iterable $elements,
        Traversable $collection,
        KeyPreservation $keyPreservation
    ): Traversable {
        return match ($keyPreservation) {
            KeyPreservation::DISCARD  => new ArrayIterator(iterator_to_array($elements, false)),
            KeyPreservation::PRESERVE => $collection
        };
    }
}
