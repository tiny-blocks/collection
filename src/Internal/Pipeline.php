<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * Represents the source of a collection and the operations that wait for the read.
 *
 * The copies of a collection share it, so what one of them reads is not evaluated again by the others. Its properties
 * are the payload of a serialized collection, which other versions of the library also read.
 *
 * @template TValue
 */
interface Pipeline
{
    /**
     * Returns the number of elements.
     *
     * @return int The number of elements, which a lazy pipeline reads all to find out.
     */
    public function size(): int;

    /**
     * Returns the pipeline that runs one more operation.
     *
     * @param Operation<int|string, mixed> $operation The operation to run after the ones already here.
     * @return Pipeline<TValue> The pipeline that has it.
     */
    public function pipe(Operation $operation): Pipeline;

    /**
     * Tells whether there is no element.
     *
     * @return bool True when there is none. A lazy pipeline stops at the first one.
     */
    public function isEmpty(): bool;

    /**
     * Returns the elements when they are already in memory and no operation waits.
     *
     * @return array<int|string, TValue>|null The elements, or null when reading them still has a cost.
     */
    public function settled(): ?array;

    /**
     * Returns the elements that the operations give.
     *
     * @return array<int|string, TValue>|Generator<int|string, TValue> An array when eager, a generator when lazy.
     */
    public function elements(): array|Generator;

    /**
     * Returns a generator of the elements, which runs no operation before its first element is asked for.
     *
     * @return Generator<int|string, TValue> The elements, one at a time.
     */
    public function iterator(): Generator;
}
