<?php

declare(strict_types=1);

namespace TinyBlocks\Collection;

use Closure;
use JsonSerializable;
use TinyBlocks\Collection\Internal\Comparing\Comparison;
use TinyBlocks\Collection\Internal\Comparing\Sequence;
use TinyBlocks\Collection\Internal\EagerPipeline;
use TinyBlocks\Collection\Internal\Elements;
use TinyBlocks\Collection\Internal\Hashing\Fingerprint;
use TinyBlocks\Collection\Internal\LazyPipeline;
use TinyBlocks\Collection\Internal\Operations\Resolving\Each;
use TinyBlocks\Collection\Internal\Operations\Resolving\Equality;
use TinyBlocks\Collection\Internal\Operations\Resolving\Extreme;
use TinyBlocks\Collection\Internal\Operations\Resolving\Find;
use TinyBlocks\Collection\Internal\Operations\Resolving\Join;
use TinyBlocks\Collection\Internal\Operations\Resolving\Position;
use TinyBlocks\Collection\Internal\Operations\Resolving\Reduce;
use TinyBlocks\Collection\Internal\Operations\Resolving\Size;
use TinyBlocks\Collection\Internal\Operations\Transforming\Add;
use TinyBlocks\Collection\Internal\Operations\Transforming\DiscardKeys;
use TinyBlocks\Collection\Internal\Operations\Transforming\Distinct;
use TinyBlocks\Collection\Internal\Operations\Transforming\Filter;
use TinyBlocks\Collection\Internal\Operations\Transforming\FlatMap;
use TinyBlocks\Collection\Internal\Operations\Transforming\GroupInto;
use TinyBlocks\Collection\Internal\Operations\Transforming\KeyInto;
use TinyBlocks\Collection\Internal\Operations\Transforming\Map;
use TinyBlocks\Collection\Internal\Operations\Transforming\Merge;
use TinyBlocks\Collection\Internal\Operations\Transforming\Rearrange;
use TinyBlocks\Collection\Internal\Operations\Transforming\Remove;
use TinyBlocks\Collection\Internal\Operations\Transforming\RemoveAll;
use TinyBlocks\Collection\Internal\Operations\Transforming\Segment;
use TinyBlocks\Collection\Internal\Pipeline;
use TinyBlocks\Collection\Internal\Serialization;
use Traversable;
use UnitEnum;

use function is_array;
use function is_object;

/**
 * Default Collectible implementation backed by an eager or lazy evaluation pipeline.
 *
 * <p>A subclass gives methods to a list of elements. Give it methods only. Every operation returns a new
 * collection, so a property of the subclass is not kept, and a constructor of its own is not supported.</p>
 *
 * @template-covariant TValue
 * @implements Collectible<TValue>
 */
class Collection implements Collectible, JsonSerializable
{
    /** @param Pipeline<TValue> $pipeline */
    private function __construct(private readonly Pipeline $pipeline)
    {
    }

    public static function createFrom(iterable $elements): static
    {
        return new static(pipeline: EagerPipeline::from(
            elements: is_array($elements) ? $elements : Elements::in(source: $elements)
        ));
    }

    public static function createLazyFrom(iterable $elements): static
    {
        return new static(pipeline: LazyPipeline::from(source: $elements));
    }

    public static function createFromEmpty(): static
    {
        return static::createFrom(elements: []);
    }

    public static function createFromClosure(Closure $factory): static
    {
        return new static(pipeline: EagerPipeline::from(elements: Elements::in(source: $factory())));
    }

    public static function createLazyFromEmpty(): static
    {
        return static::createLazyFrom(elements: []);
    }

    public static function createLazyFromClosure(Closure $factory): static
    {
        return new static(pipeline: LazyPipeline::fromClosure(factory: $factory));
    }

    public function add(mixed ...$elements): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: Add::these(newElements: $elements)));
    }

    public function map(Closure ...$transformations): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: new Map(transformations: $transformations)));
    }

    public function each(Closure ...$actions): void
    {
        Each::on(actions: $actions, elements: $this->pipeline->elements());
    }

    public function last(mixed $defaultValueIfNotFound = null): mixed
    {
        return Position::last(elements: $this->pipeline->elements(), defaultValueIfNotFound: $defaultValueIfNotFound);
    }

    public function sort(Order $order = Order::ASCENDING_KEY, ?Closure $comparator = null): static
    {
        $operation = Rearrange::by(order: $order, comparator: $comparator);

        return new static(pipeline: $this->pipeline->pipe(operation: $operation));
    }

    public function count(): int
    {
        return Size::of(elements: $this->pipeline->elements());
    }

    public function first(mixed $defaultValueIfNotFound = null): mixed
    {
        return Position::first(elements: $this->pipeline->elements(), defaultValueIfNotFound: $defaultValueIfNotFound);
    }

    public function getBy(int $index, mixed $defaultValueIfNotFound = null): mixed
    {
        return Position::at(
            index: $index,
            elements: $this->pipeline->elements(),
            defaultValueIfNotFound: $defaultValueIfNotFound
        );
    }

    /**
     * Returns a new collection whose keys are derived from the elements.
     *
     * <p>The classifier receives each element and returns its key. An enum case gives its value, or its name when it
     * has no value. When several elements have the same key, the last one stays, in the position of the first. To keep
     * all of them, use {@see Collection::groupBy()}.</p>
     *
     * <p>Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes. Pass contribution:
     * O(n) time, O(n) space. Buffers all elements before emitting. Breaks streaming.</p>
     *
     * @param Closure(TValue): (array-key|UnitEnum) $classifier Maps each element to its key.
     * @return static A new collection with one element per key.
     */
    public function keyBy(Closure $classifier): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: KeyInto::by(classifier: $classifier)));
    }

    public function merge(Collectible $other): static
    {
        $settled = $other instanceof Collection ? $other->pipeline->settled() : null;

        return new static(pipeline: $this->pipeline->pipe(operation: Merge::with(other: $other, settled: $settled)));
    }

    public function slice(int $offset, int $length = -1): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: Segment::from(length: $length, offset: $offset)));
    }

    public function equals(Collectible $other): bool
    {
        return $this === $other || Sequence::of(elements: $this->pipeline->elements())->matches(
            other: $other instanceof Collection ? $other->pipeline->elements() : $other,
            equality: static fn(mixed $left, mixed $right): bool => is_object($left)
                && is_object($right)
                && new Comparison()->areObjectsEqual(left: $left, right: $right)
        );
    }

    public function filter(?Closure ...$predicates): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: new Filter(predicates: $predicates)));
    }

    public function findBy(Closure ...$predicates): mixed
    {
        return Find::firstMatch(elements: $this->pipeline->elements(), predicates: $predicates);
    }

    /**
     * Tells whether at least one element satisfies the predicate.
     *
     * <p>An empty collection has none, so the answer is <code>false</code>.</p>
     *
     * <p>Eager: O(P + n) on first terminal call, O(n) on subsequent calls. Lazy: O(P) per call. Short-circuits at the
     * first element that satisfies the predicate.</p>
     *
     * @param Closure(TValue): bool $predicate The condition to test each element against.
     * @return bool True if one element satisfies the predicate.
     */
    public function hasAny(Closure $predicate): bool
    {
        foreach ($this->pipeline->elements() as $element) {
            if ($predicate($element)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the lowest element, or a default if the collection is empty.
     *
     * <p>Without a comparator, elements are compared as {@see Collection::sort()} does with
     * {@see Order::ASCENDING_VALUE}. Among equal elements, it is the first one.</p>
     *
     * <p>Eager: O(P + n) on first terminal call, O(n) on subsequent calls. Lazy: O(P + n) per call. O(1) intermediate
     * space with a comparator, and O(n) without one.</p>
     *
     * @template TDefault
     * @param (Closure(TValue, TValue): int)|null $comparator Custom comparison function.
     * @param TDefault $defaultValueIfNotFound Value returned when empty.
     * @return TValue|TDefault The lowest element or the default.
     */
    public function lowest(?Closure $comparator = null, mixed $defaultValueIfNotFound = null): mixed
    {
        return Extreme::lowest(
            elements: $this->pipeline->elements(),
            comparator: $comparator,
            defaultValueIfNotFound: $defaultValueIfNotFound
        );
    }

    public function reduce(Closure $accumulator, mixed $initial): mixed
    {
        return Reduce::from(initial: $initial, elements: $this->pipeline->elements(), accumulator: $accumulator);
    }

    public function remove(mixed $element): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: Remove::element(element: $element)));
    }

    public function toJson(KeyPreservation $keyPreservation = KeyPreservation::PRESERVE): string
    {
        return Serialization::of(
            elements: $this->pipeline->elements(),
            collection: $this,
            keyPreservation: $keyPreservation
        )->toJson();
    }

    public function flatten(): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: FlatMap::oneLevel()));
    }

    public function groupBy(Closure $classifier): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: GroupInto::by(classifier: $classifier)));
    }

    /**
     * Tells whether every element satisfies the predicate.
     *
     * <p>An empty collection has no element that fails it, so the answer is <code>true</code>.</p>
     *
     * <p>Eager: O(P + n) on first terminal call, O(n) on subsequent calls. Lazy: O(P) per call. Short-circuits at the
     * first element that does not satisfy the predicate.</p>
     *
     * @param Closure(TValue): bool $predicate The condition to test each element against.
     * @return bool True if all the elements satisfy the predicate.
     */
    public function hasOnly(Closure $predicate): bool
    {
        foreach ($this->pipeline->elements() as $element) {
            if (!$predicate($element)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the highest element, or a default if the collection is empty.
     *
     * <p>Without a comparator, elements are compared as {@see Collection::sort()} does with
     * {@see Order::DESCENDING_VALUE}. Among equal elements, it is the first one.</p>
     *
     * <p>Eager: O(P + n) on first terminal call, O(n) on subsequent calls. Lazy: O(P + n) per call. O(1) intermediate
     * space with a comparator, and O(n) without one.</p>
     *
     * @template TDefault
     * @param (Closure(TValue, TValue): int)|null $comparator Custom comparison function.
     * @param TDefault $defaultValueIfNotFound Value returned when empty.
     * @return TValue|TDefault The highest element or the default.
     */
    public function highest(?Closure $comparator = null, mixed $defaultValueIfNotFound = null): mixed
    {
        return Extreme::highest(
            elements: $this->pipeline->elements(),
            comparator: $comparator,
            defaultValueIfNotFound: $defaultValueIfNotFound
        );
    }

    public function isEmpty(): bool
    {
        return Size::isZero(elements: $this->pipeline->elements());
    }

    public function toArray(KeyPreservation $keyPreservation = KeyPreservation::PRESERVE): array
    {
        return Serialization::of(
            elements: $this->pipeline->elements(),
            collection: $this,
            keyPreservation: $keyPreservation
        )->toArray();
    }

    public function contains(mixed $element): bool
    {
        return Equality::exists(element: $element, elements: $this->pipeline->elements());
    }

    /**
     * Returns a new collection without the repeated elements.
     *
     * <p>Two elements are the same by the rules of {@see Collection::contains()}. The first occurrence stays, under its
     * key.</p>
     *
     * <p>Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes. Pass contribution:
     * O(n) time, O(n) space, and O(n²) time when the elements declare <code>equals()</code> without
     * <code>hashCode()</code>. Streams, so a stage that needs few elements stops the read.</p>
     *
     * @return static A new collection where no element repeats.
     */
    public function distinct(): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: new Distinct()));
    }

    /**
     * Returns the elements as they are, without converting them.
     *
     * <p>Unlike {@see Collection::toArray()}, objects stay objects. The keys are preserved, so when a lazy
     * collection yields the same key more than once, the last element of that key is the one returned.</p>
     *
     * <p>Eager: amortized O(P) on first terminal call, O(1) on subsequent calls (cached). Lazy: O(P) per call.
     * O(n) space.</p>
     *
     * @return array<int|string, TValue> The elements, by key.
     */
    public function elements(): array
    {
        $elements = $this->pipeline->elements();

        return is_array($elements) ? $elements : iterator_to_array($elements);
    }

    /**
     * Returns a hash derived from the elements, in order.
     *
     * <p>The contract pairs with {@see Collection::equals()}: when <code>$a->equals($b)</code> holds,
     * <code>$a->hashCode() === $b->hashCode()</code> also holds. As in <code>equals()</code>, keys and the class
     * of the collection do not count. An element that declares <code>equals()</code> without
     * <code>hashCode()</code> contributes only its class. A subclass that overrides <code>equals()</code> has to
     * override <code>hashCode()</code> as well.</p>
     *
     * <p>Different collections can have the same hash, so confirm a match with <code>equals()</code>.</p>
     *
     * <p>Stability across versions is not guaranteed, so the hash is not meant to be stored. O(P + n) time,
     * O(1) intermediate space.</p>
     *
     * @return string The hash of the elements.
     */
    public function hashCode(): string
    {
        return Fingerprint::of(elements: $this->pipeline->elements());
    }

    public function removeAll(?Closure $predicate = null): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: RemoveAll::matching(predicate: $predicate)));
    }

    public function getIterator(): Traversable
    {
        return $this->pipeline->iterator();
    }

    public function joinToString(string $separator): string
    {
        return Join::elements(elements: $this->pipeline->elements(), separator: $separator);
    }

    /**
     * Returns the elements for the native <code>json_encode</code>, which writes each one as it writes it alone.
     *
     * <p>The JSON can differ from {@see Collection::toJson()}, which serializes the elements. As there, keys that are
     * not a list give an object, and {@see Collection::discardingKeys()} gives a list. Encoding reads the collection,
     * so a lazy one over a source that is read only once cannot be read again.</p>
     *
     * @return mixed The elements, by key.
     */
    public function jsonSerialize(): mixed
    {
        return $this->elements();
    }

    /**
     * Returns a new collection with the same elements, whose keys are renumbered from zero.
     *
     * <p>A collection that was filtered, sorted, or had elements removed becomes a list again, and is written as one
     * inside another object.</p>
     *
     * <p>Call site: O(1) time, O(1) space. Appends a pipeline stage in both eager and lazy modes. Pass contribution:
     * O(n) time, O(1) space.</p>
     *
     * @return static A new collection with the elements as a list.
     */
    public function discardingKeys(): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: new DiscardKeys()));
    }
}
