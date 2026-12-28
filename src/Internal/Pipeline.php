<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * Defines a processing pipeline that composes a sequence of operations
 * over a stream of elements.
 *
 * The evaluation strategy (lazy or eager) is determined by the
 * concrete implementation, encapsulating the Strategy pattern.
 *
 * Complexity notation used throughout this interface:
 *
 *  - n = number of source elements at the time of the terminal call.
 *  - P = total cost of running all chained stages over n elements (the "fused pass"). For a pipeline
 *        of pure per-element stages, P is O(n * s) where s is the number of stages. Stages with
 *        non-linear contributions (e.g., `sort` is O(n log n)) dominate P.
 *
 * @template TValue
 */
interface Pipeline
{
    /**
     * Returns the last element, or a default if empty.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (cached).
     *        O(n) cached space.
     * Lazy: O(P) per call. Must reach the end of the pipeline. O(1) intermediate space.
     *
     * @template TDefault
     * @param TDefault $defaultValueIfNotFound Value returned when empty.
     * @return TValue|TDefault The last element or the default.
     */
    public function last(mixed $defaultValueIfNotFound): mixed;

    /**
     * Adds a new operation stage to the pipeline.
     *
     * Returns a new pipeline instance containing all previous stages
     * plus the given operation, preserving immutability.
     *
     * Eager: O(1) time, O(1) space. Appends the stage. Materialization deferred to first terminal access.
     * Lazy: O(1) time, O(1) space. Appends the stage without iterating.
     *
     * @param Operation<int|string, mixed> $operation The operation to append as the next stage.
     * @return Pipeline<TValue> A new pipeline with the added stage.
     */
    public function pipe(Operation $operation): Pipeline;

    /**
     * Returns the total number of elements in the pipeline.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (cached).
     *        O(n) cached space.
     * Lazy: O(P) per call (must reach the end of the pipeline). O(1) intermediate space.
     *
     * @return int The element count.
     */
    public function count(): int;

    /**
     * Returns the first element, or a default if empty.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (cached).
     *        O(n) cached space.
     * Lazy: O(P_first) per call. Short-circuits at the first emitted element. O(1) intermediate space.
     *
     * @template TDefault
     * @param TDefault $defaultValueIfNotFound Value returned when empty.
     * @return TValue|TDefault The first element or the default.
     */
    public function first(mixed $defaultValueIfNotFound): mixed;

    /**
     * Returns the element at the given zero-based position, whatever its key.
     *
     * Eager: amortized O(P) on first terminal call. On subsequent calls (cached), O(1) for a list and
     *        O(index) for other keys. O(n) cached space.
     * Lazy: O(P_index) per call. Short-circuits at the requested position. O(1) intermediate space.
     *
     * @template TDefault
     * @param int $index The zero-based position.
     * @param TDefault $defaultValueIfNotFound Value returned when the index is out of bounds.
     * @return TValue|TDefault The element at the index or the default.
     */
    public function getBy(int $index, mixed $defaultValueIfNotFound): mixed;

    /**
     * Determines whether the pipeline has no elements.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (cached).
     *        O(n) cached space.
     * Lazy: O(P_first) per call. Short-circuits at the first emitted element. O(1) intermediate space.
     *
     * @return bool True if the pipeline is empty.
     */
    public function isEmpty(): bool;

    /**
     * Executes all accumulated stages and yields the resulting elements.
     *
     * Eager: amortized O(P) on first terminal call. O(n) on subsequent calls (over cached result).
     *        O(n) cached space.
     * Lazy: O(P) per iteration. O(1) intermediate space.
     *
     * @return Generator<int, TValue> A generator producing the processed elements.
     */
    public function process(): Generator;

    /**
     * Returns the resulting elements in the cheapest form the strategy has for a single read.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (the cached array itself).
     * Lazy: O(P) per iteration. O(1) intermediate space.
     *
     * @return array<int|string, TValue>|Generator<int|string, TValue> The array when eager, a generator when lazy.
     */
    public function elements(): array|Generator;
}
