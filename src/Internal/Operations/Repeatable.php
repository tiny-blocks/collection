<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

/**
 * Represents an operation whose consecutive repetitions form a single stage.
 *
 * A collection built in a loop then holds one stage instead of one per iteration.
 *
 * @template TKey of int|string
 * @template TValue
 * @extends Operation<TKey, TValue>
 */
interface Repeatable extends Operation
{
    /**
     * Returns the values the operation works with.
     *
     * @return Operands The operands, in the order they were given.
     */
    public function operands(): Operands;

    /**
     * Returns the operation equivalent to this one followed by the same operation over the given operands.
     *
     * @param Operands $operands The operands of the operation that comes next.
     * @return Repeatable<TKey, TValue> The single operation that replaces both.
     */
    public function extendedWith(Operands $operands): Repeatable;
}
