<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

use Generator;

/**
 * Represents a single processing stage of a collection.
 *
 * Each operation has two forms, whose elements, keys, and order of the closures are the same. Streaming holds one
 * element at a time, unless the operation needs all of them, as sorting does. Collecting puts the result directly in
 * an array, which is faster when nothing else follows.
 *
 * @template TKey of int|string
 * @template TValue
 */
interface Operation
{
    /**
     * Processes the given elements on demand and yields the result.
     *
     * @param iterable<TKey, TValue> $elements The elements to process.
     * @return Generator<TKey, TValue> A generator yielding the processed elements.
     */
    public function apply(iterable $elements): Generator;

    /**
     * Processes the given elements and returns the result in memory.
     *
     * @param iterable<TKey, TValue> $elements The elements to process. No key repeats.
     * @return array<TKey, TValue> The processed elements.
     */
    public function collect(iterable $elements): array;
}
