<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

use Closure;

/**
 * Represents an operation that calls closures on each element, whatever the other elements are.
 *
 * Consecutive ones run in a single pass, where each element goes through all of them before the next one is read.
 *
 * @template TKey of int|string
 * @template TValue
 * @extends Fusible<TKey, TValue>
 */
interface Elementwise extends Fusible
{
    /**
     * Tells whether the closures choose if an element stays, instead of giving its new value.
     *
     * @return bool True when they choose.
     */
    public function selects(): bool;

    /**
     * Returns the closures that each element goes through. Each one receives the element and its key.
     *
     * @return array<int|string, Closure> The closures, in the order they run.
     */
    public function closures(): array;
}
