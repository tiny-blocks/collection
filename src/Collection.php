<?php

declare(strict_types=1);

namespace TinyBlocks\Collection;

use Closure;
use JsonSerializable;
use TinyBlocks\Collection\Internal\Comparing\Comparison;
use TinyBlocks\Collection\Internal\Comparing\Sequence;
use TinyBlocks\Collection\Internal\EagerPipeline;
use TinyBlocks\Collection\Internal\Hashing\Fingerprint;
use TinyBlocks\Collection\Internal\LazyPipeline;
use TinyBlocks\Collection\Internal\Operations\Resolving\Each;
use TinyBlocks\Collection\Internal\Operations\Resolving\Equality;
use TinyBlocks\Collection\Internal\Operations\Resolving\Find;
use TinyBlocks\Collection\Internal\Operations\Resolving\Join;
use TinyBlocks\Collection\Internal\Operations\Resolving\Reduce;
use TinyBlocks\Collection\Internal\Operations\Transforming\Add;
use TinyBlocks\Collection\Internal\Operations\Transforming\DiscardKeys;
use TinyBlocks\Collection\Internal\Operations\Transforming\Filter;
use TinyBlocks\Collection\Internal\Operations\Transforming\FlatMap;
use TinyBlocks\Collection\Internal\Operations\Transforming\GroupInto;
use TinyBlocks\Collection\Internal\Operations\Transforming\Map;
use TinyBlocks\Collection\Internal\Operations\Transforming\Merge;
use TinyBlocks\Collection\Internal\Operations\Transforming\Rearrange;
use TinyBlocks\Collection\Internal\Operations\Transforming\Remove;
use TinyBlocks\Collection\Internal\Operations\Transforming\RemoveAll;
use TinyBlocks\Collection\Internal\Operations\Transforming\Segment;
use TinyBlocks\Collection\Internal\Pipeline;
use TinyBlocks\Collection\Internal\Serialization;
use Traversable;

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
    /**
     * @param Pipeline<TValue> $pipeline
     */
    private function __construct(private readonly Pipeline $pipeline)
    {
    }

    public static function createFrom(iterable $elements): static
    {
        return new static(pipeline: EagerPipeline::from(source: $elements));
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
        return new static(pipeline: EagerPipeline::fromClosure(factory: $factory));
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
        return new static(pipeline: $this->pipeline->pipe(operation: Map::using(...$transformations)));
    }

    public function each(Closure ...$actions): void
    {
        Each::on(actions: $actions, elements: $this->pipeline->elements());
    }

    public function last(mixed $defaultValueIfNotFound = null): mixed
    {
        return $this->pipeline->last(defaultValueIfNotFound: $defaultValueIfNotFound);
    }

    public function sort(Order $order = Order::ASCENDING_KEY, ?Closure $comparator = null): static
    {
        $operation = Rearrange::by(order: $order, comparator: $comparator);

        return new static(pipeline: $this->pipeline->pipe(operation: $operation));
    }

    public function count(): int
    {
        return $this->pipeline->count();
    }

    public function first(mixed $defaultValueIfNotFound = null): mixed
    {
        return $this->pipeline->first(defaultValueIfNotFound: $defaultValueIfNotFound);
    }

    public function getBy(int $index, mixed $defaultValueIfNotFound = null): mixed
    {
        return $this->pipeline->getBy(index: $index, defaultValueIfNotFound: $defaultValueIfNotFound);
    }

    public function merge(Collectible $other): static
    {
        return new static(pipeline: $this->pipeline->pipe(operation: Merge::with(other: $other)));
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
        return new static(pipeline: $this->pipeline->pipe(operation: Filter::matching(...$predicates)));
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

    public function isEmpty(): bool
    {
        return $this->pipeline->isEmpty();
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
        return $this->pipeline->process();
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
     * so a lazy one over a generator cannot be read again.</p>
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
