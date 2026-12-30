<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use ArrayIterator;
use Closure;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Playlist;
use TinyBlocks\Collection\Collectible;
use TinyBlocks\Collection\Collection;

final class CollectionFusionTest extends TestCase
{
    #[DataProvider('collectionsDataProvider')]
    public function testMapWhenChainedManyTimesThenAllRunInOrder(Closure $createFrom): void
    {
        /** @Given a collection */
        $collection = $createFrom([1, 2]);

        /** @When mapping it more times than the stages it can hold apart */
        for ($position = 0; $position < 70; $position++) {
            $collection = $collection->map(
                transformations: static fn(int $value): int => (($value * 3 + $position) % 1009)
            );
        }

        /** @Then the result is the one of running them one after the other */
        $expected = array_map(
            static fn(int $value): int => array_reduce(
                range(0, 69),
                static fn(int $carry, int $position): int => (($carry * 3 + $position) % 1009),
                $value
            ),
            [1, 2]
        );
        self::assertSame($expected, $collection->elements());
    }

    #[DataProvider('collectionsDataProvider')]
    public function testRemoveWhenChainedManyTimesThenNoneOfThemRemains(Closure $createFrom): void
    {
        /** @Given a collection */
        $collection = $createFrom(range(0, 71));

        /** @When removing, more times than the stages it can hold apart */
        for ($element = 1; $element <= 70; $element++) {
            $collection = $collection->remove(element: $element);
        }

        /** @Then only the others remain, under their keys */
        self::assertSame([0 => 0, 71 => 71], $collection->elements());
    }

    public function testChainWhenKeysAreNotScalarThenClosuresReceiveThem(): void
    {
        /** @Given a source whose keys are dates */
        $source = static function (): Generator {
            yield new DateTimeImmutable('2026-01-01T00:00:00Z') => 1;
            yield new DateTimeImmutable('2027-01-01T00:00:00Z') => 2;
        };

        /** @When two operations use the keys */
        $actual = Collection::createLazyFromClosure(factory: $source)
            ->map(transformations: static fn(int $value, DateTimeImmutable $key): string => $key->format('Y'))
            ->filter(static fn(string $value, DateTimeImmutable $key): bool => $key->format('Y') === '2027')
            ->discardingKeys()
            ->elements();

        /** @Then each element was seen with its own key */
        self::assertSame(['2027'], $actual);
    }

    #[DataProvider('collectionsDataProvider')]
    public function testMergeWhenChainedManyTimesThenElementsKeepTheOrder(Closure $createFrom): void
    {
        /** @Given a collection */
        $collection = $createFrom([0]);

        /** @When merging, more times than the stages it can hold apart */
        for ($position = 1; $position <= 70; $position++) {
            $collection = $collection->merge(other: $createFrom(['key' => $position]));
        }

        /** @Then the elements are in the order they were merged */
        self::assertSame(range(0, 70), $collection->elements());
    }

    public function testMergeWhenTheOtherIsPendingThenItsOperationsRunOnce(): void
    {
        /** @Given the number of times an element was transformed */
        $calls = 0;

        /** @And a collection that was not read yet */
        $other = Collection::createFrom(elements: ['k' => 1])->map(static function (int $value) use (&$calls): int {
            $calls++;

            return ($value + 1);
        });

        /** @And another one merged with it */
        $collection = Collection::createFrom(elements: ['k' => 0])->merge(other: $other);

        /** @When both are read */
        $actual = [$collection->elements(), $other->elements()];

        /** @Then the elements of the first are renumbered, and the ones of the second keep their keys */
        self::assertSame([[0, 2], ['k' => 2]], $actual);

        /** @And the transformation was not repeated */
        self::assertSame(1, $calls);
    }

    public function testMergeWhenTheOtherIsLazyAndPendingThenItsOperationsRun(): void
    {
        /** @Given a lazy collection with an operation */
        $other = Collection::createLazyFrom(elements: [1])
            ->map(transformations: static fn(int $value): int => ($value + 1));

        /** @When merging it */
        $actual = Collection::createFrom(elements: [1])->merge(other: $other)->elements();

        /** @Then the element was transformed */
        self::assertSame([1, 2], $actual);
    }

    public function testFilterWhenNoPredicateIsFusedThenFalsyElementsAreDropped(): void
    {
        /** @Given a collection with a falsy element that is filtered without a predicate */
        $collection = Collection::createFrom(elements: [0, 1, 2])->filter();

        /** @When mapping it */
        $actual = $collection->map(transformations: static fn(int $value): int => ($value - 1))->elements();

        /** @Then the falsy one was dropped, and the others were transformed */
        self::assertSame([1 => 0, 2 => 1], $actual);
    }

    public function testMergeWhenTheOtherIsNotACollectionThenItsElementsAreAdded(): void
    {
        /** @Given an implementation of the interface that is not a collection of the library */
        $other = $this->createStub(Collectible::class);
        $other->method('getIterator')->willReturn(new ArrayIterator(['k' => 2]));

        /** @When merging it */
        $actual = Collection::createFrom(elements: [1])->merge(other: $other)->elements();

        /** @Then its elements are there */
        self::assertSame([1, 2], $actual);
    }

    #[DataProvider('slicesDataProvider')]
    public function testSliceWhenElementsAreTransformedThenItIsTheSameAsInMemory(int $offset, int $length): void
    {
        /** @Given some elements */
        $elements = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4];

        /** @And a collection that transforms them */
        $collection = Collection::createFrom(elements: $elements)
            ->map(transformations: static fn(int $value): int => $value);

        /** @When slicing it */
        $actual = $collection->slice(offset: $offset, length: $length)->elements();

        /** @Then the elements are the ones of a slice without the transformation */
        self::assertSame(
            Collection::createFrom(elements: $elements)->slice(offset: $offset, length: $length)->elements(),
            $actual
        );
    }

    public function testSliceWhenItEndsBeforeTheElementsThenNoOtherIsTransformed(): void
    {
        /** @Given a record of the elements that were transformed */
        $transformed = [];

        /** @And a collection that transforms them */
        $collection = Collection::createFrom(elements: ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4])
            ->map(static function (int $value) use (&$transformed): int {
                $transformed[] = $value;

                return ($value * 10);
            });

        /** @When only two of them are wanted */
        $actual = $collection->slice(offset: 1, length: 2)->elements();

        /** @Then they are given under their keys */
        self::assertSame(['b' => 20, 'c' => 30], $actual);

        /** @And the ones after them were not transformed */
        self::assertSame([1, 2, 3], $transformed);
    }

    public function testSubclassWhenItReusesInternalNamesThenOperationsStillWork(): void
    {
        /** @Given a subclass with members of its own whose names exist inside the collection */
        $playlist = Playlist::createFrom(elements: ['intro']);

        /** @When extending it and merging it with another */
        $actual = $playlist->add('verse')->merge(other: Playlist::createFrom(elements: ['outro']));

        /** @Then the elements are the ones of both */
        self::assertSame(['intro', 'verse', 'outro'], $actual->elements());

        /** @And its own members are untouched */
        self::assertSame('its own read', $actual->read());
    }

    public function testRemoveAllWhenNoPredicateAndOthersFollowThenNothingRemains(): void
    {
        /** @Given a collection from which everything was removed */
        $collection = Collection::createFrom(elements: [1, 2])->removeAll();

        /** @When mapping it */
        $actual = $collection->map(transformations: static fn(int $value): int => $value)->elements();

        /** @Then it is empty */
        self::assertSame([], $actual);
    }

    #[DataProvider('collectionsDataProvider')]
    public function testChainWhenOperationsAreFusedThenEachElementGoesThroughAllBeforeTheNext(
        Closure $createFrom
    ): void {
        /** @Given a record of the calls */
        $calls = [];

        /** @And a chain of operations over each element */
        $collection = $createFrom(['a' => 1, 'b' => 2, 'c' => 3])
            ->map(static function (int $value, string $key) use (&$calls): int {
                $calls[] = sprintf('map %s', $key);

                return ($value * 10);
            })
            ->filter(static function (int $value, string $key) use (&$calls): bool {
                $calls[] = sprintf('filter %s', $key);

                return $value !== 20;
            })
            ->removeAll(predicate: static function (int $value) use (&$calls): bool {
                $calls[] = sprintf('remove %d', $value);

                return $value === 30;
            });

        /** @When it is read */
        $actual = $collection->elements();

        /** @Then only the element that passed everywhere remains, under its key */
        self::assertSame(['a' => 10], $actual);

        /** @And an element that was dropped went no further */
        self::assertSame(
            ['map a', 'filter a', 'remove 10', 'map b', 'filter b', 'map c', 'filter c', 'remove 30'],
            $calls
        );
    }

    public static function slicesDataProvider(): array
    {
        return [
            'None'                 => [0, 0],
            'All after the first'  => [1, -1],
            'All but the last two' => [0, -2],
            'Two after the first'  => [1, 2],
            'More than there are'  => [2, 9]
        ];
    }

    public static function collectionsDataProvider(): array
    {
        return [
            'Lazy'  => [Collection::createLazyFrom(...)],
            'Eager' => [Collection::createFrom(...)]
        ];
    }
}
