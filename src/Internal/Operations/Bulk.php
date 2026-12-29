<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

/**
 * Represents an operation that can collect before the ones that follow it run, when its elements are in memory.
 *
 * It is the case of an operation that has no closure of its own to interleave with the others, or that needs all the
 * elements anyway.
 *
 * @template TKey of int|string
 * @template TValue
 * @extends Operation<TKey, TValue>
 */
interface Bulk extends Operation
{
}
