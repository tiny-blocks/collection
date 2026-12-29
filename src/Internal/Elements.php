<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use TinyBlocks\Collection\Collection;

final class Elements
{
    private function __construct()
    {
    }

    /**
     * @template TValue
     * @param iterable<TValue> $source
     * @return array<int|string, TValue>
     */
    public static function in(iterable $source): array
    {
        return $source instanceof Collection ? $source->elements() : iterator_to_array($source);
    }
}
