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
     * Returns what each element goes through.
     *
     * A closure receives the element and its key. It comes with whether it chooses if the element stays, instead of
     * giving its new value.
     *
     * @return list<array{Closure, bool}> The closures, in the order they run.
     */
    public function steps(): array;
}
