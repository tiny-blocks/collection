<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use ArrayObject;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Album;
use Test\TinyBlocks\Collection\Models\Echoes;
use Test\TinyBlocks\Collection\Models\Track;
use TinyBlocks\Collection\Collection;
use WeakReference;

final class CollectionLifecycleTest extends TestCase
{
    public function testCloneWhenNotReadThenTheClosuresRunOnce(): void
    {
        /** @Given a counter */
        $calls = new ArrayObject();

        /** @And an operation that uses it */
        $transformation = static function (string $value) use ($calls): string {
            $calls->append($value);

            return $value;
        };

        /** @And an eager collection whose operation has not run */
        $collection = Collection::createFrom(elements: ['a', 'b'])->map($transformation);

        /** @And a clone of it */
        $clone = clone $collection;

        /** @When reading both */
        $actual = [$collection->elements(), $clone->elements()];

        /** @Then they have the same elements */
        self::assertSame([['a', 'b'], ['a', 'b']], $actual);

        /** @And the operation ran once for each element */
        self::assertCount(2, $calls);
    }

    #[DataProvider('useDataProvider')]
    public function testUnserializeWhenAnElementUsesItsCollectionThenItCan(string $use, array $expected): void
    {
        /** @Given an element that uses its collection when it is unserialized */
        $holder = new ArrayObject();
        $collection = Collection::createFrom(elements: [new Track(use: $use, album: $holder), 'bonus']);
        $holder->append($collection);

        /** @When the collection is serialized and read back */
        $actual = unserialize(serialize($collection));

        /** @Then the element saw the elements that are texts */
        self::assertSame($expected, array_values($actual->first()->seen));
    }

    public function testIteratorWhenCollectionIsReleasedThenItIsNotRetained(): void
    {
        /** @Given a collection */
        $collection = Collection::createFrom(elements: ['a', 'b']);

        /** @And a reference that does not keep it */
        $reference = WeakReference::create($collection);

        /** @And its iterator */
        $iterator = $collection->getIterator();

        /** @When only the iterator is left */
        unset($collection);

        /** @Then the collection is released */
        self::assertNull($reference->get());

        /** @And the iterator still gives the elements */
        self::assertSame(['a', 'b'], iterator_to_array($iterator));
    }

    public function testMergeWhenIterationIsOverriddenThenItIsAlwaysHonored(): void
    {
        /** @Given a subclass that repeats each element when iterated, and that has a pending operation */
        $echoes = Echoes::createFrom(elements: ['hey'])->add('you');

        /** @And its elements merged before it is read */
        $before = Collection::createFromEmpty()->merge(other: $echoes)->elements();

        /** @When it is read and merged again */
        $echoes->count();
        $after = Collection::createFromEmpty()->merge(other: $echoes)->elements();

        /** @Then both have the elements of the iteration */
        self::assertSame([['hey', 'hey', 'you', 'you'], ['hey', 'hey', 'you', 'you']], [$before, $after]);
    }

    #[DataProvider('eagerAndLazyDataProvider')]
    public function testUnserializeWhenSubclassHasPropertiesThenTheyAreKept(Closure $createFrom): void
    {
        /** @Given a subclass with a property and a pending operation */
        $album = $createFrom(['intro'])->add('outro')->titled(title: 'Live');

        /** @When it is serialized and read back */
        $actual = unserialize(serialize($album));

        /** @Then the property is kept */
        self::assertSame('Live', $actual->title);

        /** @And its own hook ran */
        self::assertTrue($actual->isAwake);

        /** @And so did the pending operation */
        self::assertSame(['intro', 'outro'], iterator_to_array($actual));
    }

    #[DataProvider('operationsOnUnreadPayloadDataProvider')]
    public function testUnserializeWhenNotReadThenOperationsReceiveTheElements(
        Closure $operation,
        array $expected
    ): void {
        /** @Given a collection read back from its serialized form */
        $collection = unserialize(serialize(Collection::createFrom(elements: ['a', 'b'])));

        /** @When it takes part in an operation before it is read */
        $actual = $operation($collection);

        /** @Then the result has its elements */
        self::assertSame($expected, $actual->elements());
    }

    public function testUnserializeWhenNotReadThenItIsLooselyEqualToTheOriginal(): void
    {
        /** @Given a collection with a pending operation */
        $collection = Collection::createFrom(elements: ['a'])->add('b');

        /** @When it is serialized and read back */
        $actual = unserialize(serialize($collection));

        /** @Then both have the same state, before any read */
        self::assertEquals($collection, $actual);
    }

    public function testRemoveAllWhenPredicateChangesTheElementThenTheChangeIsKept(): void
    {
        /** @Given a collection of numbers with a pending operation */
        $collection = Collection::createFrom(elements: [1, 2])->map(static fn(int $value): int => $value);

        /** @When removing with a predicate that receives the element by reference */
        $actual = $collection->removeAll(static function (int &$value): bool {
            $value *= 10;

            return false;
        });

        /** @Then the change is in the elements */
        self::assertSame([10, 20], $actual->elements());
    }

    public function testFilterWhenPredicateChangesTheKeyThenTheNextOperationReceivesIt(): void
    {
        /** @Given a predicate that receives the key by reference */
        $predicate = static function (int $value, int|string &$key): bool {
            $key = sprintf('key-%d', $key);

            return $value > 0;
        };

        /** @And a collection that uses it */
        $collection = Collection::createFrom(elements: [1, 2])->filter($predicate);

        /** @When another operation follows it */
        $actual = $collection->map(static fn(int $value): int => ($value + 1));

        /** @Then the elements are under the new keys */
        self::assertSame(['key-0' => 2, 'key-1' => 3], $actual->elements());
    }

    public static function useDataProvider(): array
    {
        return [
            'Reads it'               => ['use' => 'read', 'expected' => ['bonus']],
            'Adds to it'             => ['use' => 'add', 'expected' => ['bonus', 'encore']],
            'Merges it into another' => ['use' => 'merge', 'expected' => ['bonus']]
        ];
    }

    public static function eagerAndLazyDataProvider(): array
    {
        return [
            'Lazy'  => [Album::createLazyFrom(...)],
            'Eager' => [Album::createFrom(...)]
        ];
    }

    public static function operationsOnUnreadPayloadDataProvider(): array
    {
        return [
            'Followed by an operation' => [
                'operation' => static fn(Collection $collection): Collection => $collection->add('c'),
                'expected'  => ['a', 'b', 'c']
            ],
            'Merged into another one'  => [
                'operation' => static fn(Collection $collection): Collection => Collection::createFrom(
                    elements: ['z']
                )->merge(other: $collection),
                'expected'  => ['z', 'a', 'b']
            ]
        ];
    }
}
