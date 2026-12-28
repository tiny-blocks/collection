<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

/**
 * Represents an operation that can put its result directly in an array, when no other stage follows it.
 *
 * The elements, their keys, and the order in which closures run are the same as streaming.
 *
 * @template TKey of int|string
 * @template TValue
 * @extends Operation<TKey, TValue>
 */
interface Collecting extends Operation
{
    /**
     * Processes the given elements and returns the result in memory.
     *
     * @param iterable<TKey, TValue> $elements The input stream of elements to process.
     * @return array<TKey, TValue> The processed elements.
     */
    public function collect(iterable $elements): array;
}
