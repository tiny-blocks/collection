<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

/**
 * Represents an operation that can form a single stage with the ones that follow it.
 *
 * A single stage goes through the elements once, whatever the number of operations in it.
 *
 * @template TKey of int|string
 * @template TValue
 * @extends Operation<TKey, TValue>
 */
interface Fusible extends Operation
{
    /**
     * Tells whether the given operation can be in the same stage as this one.
     *
     * @param Operation<TKey, TValue> $operation The operation that comes later.
     * @return bool True when both can form a single stage.
     */
    public function absorbs(Operation $operation): bool;

    /**
     * Returns the operation equivalent to this one followed by the given ones.
     *
     * @param list<Operation<TKey, TValue>> $operations The operations that come next, all of them absorbed by this one.
     * @return Operation<TKey, TValue> The single operation that replaces them.
     */
    public function fusedWith(array $operations): Operation;
}
