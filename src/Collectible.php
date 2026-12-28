<?php

declare(strict_types=1);

namespace TinyBlocks\Collection;

use Closure;
use Countable;
use IteratorAggregate;
use TinyBlocks\Collection\Exceptions\NegativeSliceOffset;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\IterableMappable;
use UnitEnum;

/**
 * Immutable, type-safe collection contract with a fluent API.
 *
 * Every mutating method returns a new instance, preserving immutability.
 *
 * Two evaluation strategies are available:
 *
 *  - createFrom / createFromEmpty / createFromClosure: eager evaluation. The source is materialized
 *    into an array immediately at creation time. The first terminal call runs all chained stages
 *    in a single fused pass and caches the result. Subsequent terminal calls reuse the cache.
 *  - createLazyFrom / createLazyFromEmpty / createLazyFromClosure: lazy evaluation via generators.
 *    The source is stored by reference. Every terminal call re-runs the entire pipeline from the source.
 *
 * Complexity notation used throughout this interface:
 *
 *  - n  = number of source elements at the time of the terminal call.
 *  - P  = total time cost of running all chained transforming stages over n elements (the "fused pass").
 *         For a pipeline of pure per-element stages, P is O(n * s) where s is the number of stages.
 *         Stages with non-linear contributions (e.g., `sort` is O(n log n)) dominate P.
 *  - "Call site" = cost paid when the method is invoked.
 *  - "Pass contribution" = cost this stage adds to P when a terminal operation later triggers the pass.
 *
 * Streaming-breaking stages: `sort` and `groupBy` must buffer all elements before emitting any output.
 * Any stage placed after them in the same pipeline cannot stream and will see the full buffered set.
 * Place these stages last whenever possible.
 *
 * @template-covariant TValue
 * @extends IteratorAggregate<array-key, TValue>
 */
interface Collectible extends Countable, IteratorAggregate, IterableMappable
{
    /**
     * Creates a collection populated with the given elements using eager evaluation.
     *
     * Elements are materialized immediately into an array, enabling the fused-pass cache on the
     * first terminal access.
     *
     * The keys are preserved. A generator may yield the same key more than once, as `yield from` over two lists
     * does. An array holds one element per key, so only the last one of each key is kept. Pass
     * `iterator_to_array($generator, false)` to keep all of them.
     *
     * O(n) time, O(n) space. Iterates the input once and stores all elements.
     *
     * @template TElement of TValue
     * @param iterable<TElement> $elements The elements to populate the collection with.
     * @return static<TElement> A new collection containing the given elements.
     */
    public static function createFrom(iterable $elements): static;

    /**
     * Creates a collection populated with the given elements using lazy evaluation.
     *
     * Elements are processed on-demand through generators, consuming memory only as each element is yielded.
     *
     * A generator can be read only once, so a terminal call that goes past its first element consumes it, and the
     * next one raises `GeneratorAlreadyRead`. Comparing the collection, or hashing it, keeps in memory what
     * was read from the generator, and the elements remain available.
     *
     * A `PDOStatement` does not fail when it is read again. It gives only the rows that are left, even after
     * `isEmpty` or `first`. Use {@see Collectible::createLazyFromClosure()} with a closure that runs the query.
     *
     * O(1) time, O(1) space. Stores a reference to the iterable without iterating.
     *
     * @template TElement of TValue
     * @param iterable<TElement> $elements The elements to populate the collection with.
     * @return static<TElement> A new collection containing the given elements.
     */
    public static function createLazyFrom(iterable $elements): static;

    /**
     * Creates an empty collection using eager evaluation.
     *
     * O(1) time, O(1) space.
     *
     * @return static An empty collection.
     */
    public static function createFromEmpty(): static;

    /**
     * Creates a collection using eager evaluation from a closure that produces an iterable.
     *
     * The closure is invoked once at creation time and its result is materialized immediately
     * into an array, enabling the fused-pass cache on the first terminal access. Elements that share a key are
     * reduced to the last one of them, as in {@see Collectible::createFrom()}.
     *
     * O(n) time, O(n) space. Invokes the closure and stores all yielded elements.
     *
     * @template TElement of TValue
     * @param Closure(): iterable<TElement> $factory A closure returning an iterable of elements.
     * @return static<TElement> A new collection backed by the materialized closure result.
     */
    public static function createFromClosure(Closure $factory): static;

    /**
     * Creates an empty collection using lazy evaluation.
     *
     * O(1) time, O(1) space.
     *
     * @return static An empty collection.
     */
    public static function createLazyFromEmpty(): static;

    /**
     * Creates a collection using lazy evaluation from a closure that produces an iterable.
     *
     * The closure is invoked each time the collection is iterated, enabling safe re-iteration over
     * generators or other single-use iterables.
     *
     * O(1) time, O(1) space. Stores the closure without invoking it.
     *
     * @template TElement of TValue
     * @param Closure(): iterable<TElement> $factory A closure returning an iterable of elements.
     * @return static<TElement> A new collection backed by the given factory.
     */
    public static function createLazyFromClosure(Closure $factory): static;

    /**
     * Returns a new collection with the specified elements appended.
     *
     * Call site: amortized O(log m) time and space. Consecutive calls share a single pipeline stage in both
     * eager and lazy modes, so adding in a loop stays close to linear.
     * Pass contribution: O(m) time, O(m) space (m = number of appended elements).
     *
     * @param TValue ...$elements The elements to append.
     * @return static A new collection with the additional elements.
     */
    public function add(mixed ...$elements): static;

    /**
     * Applies one or more transformation functions to each element.
     *
     * Transformations are applied in order. Each receives the current value and key. A native function that takes
     * one argument, or that gives another meaning to the second one, has to be wrapped in a closure.
     *
     * Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes.
     * Pass contribution: O(n * t) time, O(1) space (t = number of transformations).
     *
     * @template TMapped
     * @param Closure(TValue, array-key): TMapped ...$transformations Functions applied to each element.
     * @return static<TMapped> A new collection with the transformed elements.
     */
    public function map(Closure ...$transformations): static;

    /**
     * Executes side effect actions on every element without modifying the collection.
     *
     * This is a terminal operation. The collection is not returned.
     *
     * Eager: O(P + n * a) on first terminal call. O(n * a) on subsequent calls (over cached result).
     *        O(n) cached space. a = number of actions.
     * Lazy: O(P + n * a) per call. O(1) intermediate space.
     *
     * @param Closure(TValue, array-key): void ...$actions Actions to perform on each element and its key.
     */
    public function each(Closure ...$actions): void;

    /**
     * Returns the last element, or a default if the collection is empty.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (cached).
     *        O(n) cached space.
     * Lazy: O(P) per call. Must reach the end of the pipeline. O(1) intermediate space.
     *
     * @template TDefault
     * @param TDefault $defaultValueIfNotFound Value returned when the collection is empty.
     * @return TValue|TDefault The last element or the default.
     */
    public function last(mixed $defaultValueIfNotFound = null): mixed;

    /**
     * Returns a new collection sorted by the given order and optional comparator.
     *
     * Without a comparator, the first rule that applies to all the elements orders them:
     *
     *  - Scalars, `null`, and dates by the spaceship operator.
     *  - The cases of one backed enum by their values.
     *  - Objects by their public `compareTo`, when it returns an integer and each of them accepts all the others. An
     *    exception that it raises is not caught.
     *  - Anything else by the spaceship operator, which compares the properties in the order they are declared.
     *
     * Elements keep their keys, and equal elements keep their order.
     *
     * Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes.
     * Pass contribution: O(n log n) time, O(n) space. Buffers all elements before emitting any output.
     * breaks streaming for any stage placed after `sort` in the same pipeline.
     *
     * @param Order $order The sorting direction.
     * @param (Closure(TValue, TValue): int)|null $comparator Custom comparison function.
     * @return static A new sorted collection.
     */
    public function sort(Order $order = Order::ASCENDING_KEY, ?Closure $comparator = null): static;

    /**
     * Returns the total number of elements.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (cached).
     *        O(n) cached space.
     * Lazy: O(P) per call (must reach the end of the pipeline). O(1) intermediate space.
     *
     * @return int The element count.
     */
    public function count(): int;

    /**
     * Returns the first element, or a default if the collection is empty.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (cached).
     *        O(n) cached space.
     * Lazy: O(P_first) per call. Short-circuits at the first emitted element. O(1) intermediate space.
     *
     * @template TDefault
     * @param TDefault $defaultValueIfNotFound Value returned when the collection is empty.
     * @return TValue|TDefault The first element or the default.
     */
    public function first(mixed $defaultValueIfNotFound = null): mixed;

    /**
     * Returns the element at the given zero-based position.
     *
     * The position is the place of the element in the iteration order, whatever its key. After `filter` or `sort`,
     * or with string keys, position 0 is the element that `first` returns.
     *
     * Eager: amortized O(P) on first terminal call. On subsequent calls (cached), O(1) for a list and O(index)
     *        for any other keys. O(n) cached space.
     * Lazy: O(P_index) per call. Short-circuits at the requested position. O(1) intermediate space.
     *
     * @template TDefault
     * @param int $index The zero-based position.
     * @param TDefault $defaultValueIfNotFound Value returned when the index is out of bounds.
     * @return TValue|TDefault The element at the index or the default.
     */
    public function getBy(int $index, mixed $defaultValueIfNotFound = null): mixed;

    /**
     * Merges the elements of another Collectible into the current Collection.
     *
     * Call site: amortized O(log m) time and space. Consecutive calls share a single pipeline stage in both
     * eager and lazy modes.
     * Pass contribution: O(m) time, O(m) space (m = number of elements in `other`).
     *
     * @template TOther
     * @param Collectible<TOther> $other The collection to merge with.
     * @return static<TValue|TOther> A new collection containing elements from both collections.
     */
    public function merge(Collectible $other): static;

    /**
     * Extracts a contiguous segment of the collection.
     *
     * Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes.
     * Pass contribution: O(min(offset + length, n)) time, O(1) space. Iteration short-circuits once
     * the segment is fully emitted. An early `slice(0, k)` against a generator source can avoid
     * touching the rest.
     *
     * @param int $offset Zero-based starting position.
     * @param int $length Number of elements to include. Use -1 for "until the end". A length below -1 leaves out
     *                    that many elements from the end, so -2 leaves out the last two.
     * @return static A new collection with the extracted segment.
     * @throws NegativeSliceOffset If the offset is negative.
     */
    public function slice(int $offset, int $length = -1): static;

    /**
     * Compares this collection with another for element-wise equality.
     *
     * Two collections are equal when they have the same size and every pair at the same position
     * satisfies the equality comparison of {@see Collectible::contains()}. Keys do not count.
     *
     * Eager: O(P + n) on first terminal call. O(n) on subsequent calls (over cached result).
     *        Short-circuits at the first mismatch. O(n) cached space.
     * Lazy: O(P + n) per call. Short-circuits at the first mismatch. O(1) intermediate space.
     *
     * @param Collectible<mixed> $other The collection to compare against.
     * @return bool True if both collections are element-wise equal.
     */
    public function equals(Collectible $other): bool;

    /**
     * Retains only elements satisfying all given predicates.
     *
     * Without predicates, falsy values are removed.
     *
     * Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes.
     * Pass contribution: O(n * p) time, O(1) space (p = number of predicates).
     *
     * @param (Closure(TValue, array-key): bool)|null ...$predicates Conditions each element and its key must meet.
     * @return static A new collection with only the matching elements.
     */
    public function filter(?Closure ...$predicates): static;

    /**
     * Finds the first element that satisfies any given predicate.
     * Without predicates, returns null.
     *
     * Eager: O(P + n * p) on first terminal call (triggers fused pass and scans the result).
     *        O(n * p) on subsequent calls. Short-circuits when found. p = number of predicates.
     *        O(n) cached space.
     * Lazy: O(P + p) per emitted element. Short-circuits when found. O(1) intermediate space.
     *
     * @param Closure(TValue): bool ...$predicates Conditions to test each element against.
     * @return TValue|null The first matching element or null if no match is found.
     */
    public function findBy(Closure ...$predicates): mixed;

    /**
     * Reduces the collection to a single accumulated value.
     *
     * The accumulator receives the carry and the current element.
     *
     * Eager: O(P + n) on first terminal call. O(n) on subsequent calls (over cached result).
     *        O(n) cached space.
     * Lazy: O(P + n) per call. O(1) intermediate space (single carry value).
     *
     * @template TCarry
     * @param Closure(TCarry, TValue): TCarry $accumulator Combines the carry with each element.
     * @param TCarry $initial The starting value for the accumulation.
     * @return TCarry The final accumulated result.
     */
    public function reduce(Closure $accumulator, mixed $initial): mixed;

    /**
     * Returns a new collection with the specified element removed.
     *
     * All occurrences of the element are removed, by the equality comparison of {@see Collectible::contains()}.
     *
     * Call site: amortized O(log m) time and space. Consecutive calls share a single pipeline stage in both
     * eager and lazy modes.
     * Pass contribution: O(n * r) time, O(1) space (r = number of elements to remove).
     *
     * @param mixed $element The element to remove.
     * @return static A new collection without the specified element.
     */
    public function remove(mixed $element): static;

    /**
     * Converts the Collection to a JSON string.
     *
     * Eager: O(P + n) on first terminal call. O(n) on subsequent calls (over cached result).
     *        O(n) cached space plus O(n) for the JSON string.
     * Lazy: O(P + n) per call. O(n) for the JSON string.
     *
     * The key preservation behavior should be provided from the `KeyPreservation` enum:
     *  - {@see KeyPreservation::PRESERVE}: Preserves the array keys. A lazy collection may yield the same key more
     *    than once, and then only the last element of that key is present.
     *  - {@see KeyPreservation::DISCARD}: Discards the keys of the collection, so the result is a list with every
     *    element. The keys inside the elements stay as they are.
     *
     * By default, `KeyPreservation::PRESERVE` is used.
     *
     * @param KeyPreservation $keyPreservation The option to preserve or discard array keys.
     * @return string The resulting JSON string.
     * @throws UnmappableSource If an element cannot be written in JSON.
     */
    public function toJson(KeyPreservation $keyPreservation = KeyPreservation::PRESERVE): string;

    /**
     * Flattens nested iterables by exactly one level. Non-iterable elements are yielded as-is.
     * The keys are renumbered from zero.
     *
     * Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes.
     * Pass contribution: O(n + s) time, O(1) space (s = total nested elements across all iterables).
     *
     * @return static<mixed> A new collection with elements flattened by one level.
     */
    public function flatten(): static;

    /**
     * Groups elements by a key derived from each element.
     *
     * The classifier receives each element and must return the group key. The resulting collection
     * contains key-to-element-list pairs. An enum case groups by its value, or by its name when it has no value.
     *
     * Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes.
     * Pass contribution: O(n) time, O(n) space. Buffers all groups before emitting. Breaks streaming.
     *
     * @param Closure(TValue): (array-key|UnitEnum) $classifier Maps each element to its group key.
     * @return static<list<TValue>> A new collection of grouped elements.
     */
    public function groupBy(Closure $classifier): static;

    /**
     * Determines whether the collection has no elements.
     *
     * Eager: amortized O(P) on first terminal call. O(1) on subsequent calls (cached).
     *        O(n) cached space.
     * Lazy: O(P_first) per call. Short-circuits at the first emitted element. O(1) intermediate space.
     *
     * @return bool True if the collection is empty.
     */
    public function isEmpty(): bool;

    /**
     * Converts the Collection to an array of portable values.
     *
     * The elements are serialized: an object becomes an array or a scalar, and a date becomes text. Iterate the
     * collection to read the elements themselves.
     *
     * Eager: O(P + n) on first terminal call. O(n) on subsequent calls (over cached result).
     *        O(n) cached space.
     * Lazy: O(P + n) per call. O(n) for the resulting array.
     *
     * The key preservation behavior should be provided from the `KeyPreservation` enum:
     *  - {@see KeyPreservation::PRESERVE}: Preserves the array keys. A lazy collection may yield the same key more
     *    than once, and then only the last element of that key is present.
     *  - {@see KeyPreservation::DISCARD}: Discards the keys of the collection, so the result is a list with every
     *    element. The keys inside the elements stay as they are.
     *
     * By default, `KeyPreservation::PRESERVE` is used.
     *
     * @param KeyPreservation $keyPreservation The option to preserve or discard array keys.
     * @return array<int|string, mixed> The resulting array, with every element serialized.
     */
    public function toArray(KeyPreservation $keyPreservation = KeyPreservation::PRESERVE): array;

    /**
     * Determines whether the collection contains the specified element.
     *
     * Two elements are equal when the first rule that applies to them says so:
     *
     *  - Scalars, `null`, and arrays compare with `===`, and so does an object with anything that is not an object.
     *  - An instance is always equal to itself. Enums, and native objects that hide their state (connections,
     *    iterators), are equal only to themselves.
     *  - Objects of the same class that declare a public `equals` compare through it. A date class has to declare
     *    `hashCode` as well.
     *  - Dates compare by the moment they represent, whatever their class and timezone.
     *  - Any other objects are equal when they have the same class and equal properties. Scalars in the properties
     *    compare with `===`, so `'00123'` differs from `'123'`. Arrays in the properties compare by key, in any order.
     *    Objects in the properties compare by these rules, and may refer to each other in cycles.
     *
     * Eager: O(P + n) on first terminal call (triggers fused pass and scans the result).
     *        O(n) on subsequent calls (scans the cached result). Short-circuits when found.
     *        O(n) cached space.
     * Lazy: O(P) per call. The search is interleaved with the pass and short-circuits when found.
     *       O(1) intermediate space.
     *
     * @param mixed $element The element to search for.
     * @return bool True if the element exists, false otherwise.
     */
    public function contains(mixed $element): bool;

    /**
     * Returns a new collection with all elements removed that satisfy the given predicate.
     * When no predicate is provided (i.e., $predicate is null), all elements are removed.
     *
     * Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes.
     * Pass contribution: O(n) time, O(1) space.
     *
     * @param (Closure(TValue): bool)|null $predicate Condition to determine which elements to remove.
     * @return static A new collection with the matching elements removed.
     */
    public function removeAll(?Closure $predicate = null): static;

    /**
     * Joins all elements into a string with the given separator.
     *
     * Eager: O(P + n) on first terminal call. O(n) on subsequent calls (over cached result).
     *        O(n) cached space plus O(n) for the resulting string.
     * Lazy: O(P + n) per call. O(n) for the resulting string.
     *
     * @param string $separator The delimiter placed between each element.
     * @return string The concatenated result.
     */
    public function joinToString(string $separator): string;
}
