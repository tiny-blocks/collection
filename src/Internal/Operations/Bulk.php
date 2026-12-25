<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

/**
 * Represents an operation with a cheaper form for elements that are already in memory.
 *
 * The result is the same as streaming, so the choice between both forms is only a matter of speed.
 *
 * @template TKey of int|string
 * @template TValue
 * @extends Operation<TKey, TValue>
 */
interface Bulk extends Operation
{
    /**
     * Processes all the given elements at once.
     *
     * @param array<TKey, TValue> $elements The elements to process.
     * @return array<TKey, TValue> The processed elements.
     */
    public function applyToAll(array $elements): array;
}
