<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Coupon;
use TinyBlocks\Collection\Collectible;
use TinyBlocks\Collection\Collection;

final class CollectionRepetitionTest extends TestCase
{
    public function testAddWhenSourceHasTextKeysThenKeysAreDiscarded(): void
    {
        /** @Given an eager collection with text keys */
        $collection = Collection::createFrom(elements: ['a' => 1, 'b' => 2]);

        /** @When adding an element */
        $actual = $collection->add(3);

        /** @Then the result is a list */
        self::assertSame([1, 2, 3], $actual->elements());
    }

    #[DataProvider('emptyCollectionsDataProvider')]
    public function testAddAndMergeWhenAlternatedThenElementsKeepTheirOrder(Collectible $collection): void
    {
        /** @Given a collection to merge */
        $other = Collection::createFrom(elements: [3, 4]);

        /** @When alternating additions, merges, and removals */
        $actual = $collection->add(1)->add(2)->merge(other: $other)->remove(element: 3)->add(5);

        /** @Then the elements are in the order of the calls */
        self::assertSame([1, 2, 4, 5], iterator_to_array($actual));
    }

    #[DataProvider('emptyCollectionsDataProvider')]
    public function testAddWhenArgumentsAreNamedAlikeThenEveryElementIsKept(Collectible $collection): void
    {
        /** @Given a collection with a text key */
        $named = $collection->merge(other: Collection::createFrom(elements: ['element' => 0]));

        /** @When adding elements that carry the same name */
        $actual = $named->add(...['element' => 1])->add(...['element' => 2]);

        /** @Then none replaces another */
        self::assertSame([0, 1, 2], iterator_to_array($actual));
    }

    #[DataProvider('emptyCollectionsDataProvider')]
    public function testAddWhenRepeatedManyTimesThenEveryElementIsKeptInOrder(Collectible $collection): void
    {
        /** @Given a range of integers */
        $integers = range(1, 2000);

        /** @When adding them one by one */
        $actual = array_reduce(
            $integers,
            static fn(Collectible $added, int $integer): Collectible => $added->add($integer),
            $collection
        );

        /** @Then the collection holds all of them, in order */
        self::assertSame($integers, iterator_to_array($actual));
    }

    #[DataProvider('emptyCollectionsDataProvider')]
    public function testMergeWhenRepeatedManyTimesThenEveryElementIsKeptInOrder(Collectible $collection): void
    {
        /** @Given a page of elements */
        $page = Collection::createFrom(elements: ['x' => 1, 'y' => 2]);

        /** @When merging it many times */
        $actual = array_reduce(
            range(1, 2000),
            static fn(Collectible $merged, int $number): Collectible => $merged->merge(other: $page),
            $collection
        );

        /** @Then the collection holds every page */
        self::assertSame(4000, $actual->count());

        /** @And the last element is the one of the last page */
        self::assertSame(2, $actual->last());
    }

    #[DataProvider('emptyCollectionsDataProvider')]
    public function testRemoveWhenRepeatedForSeveralElementsThenAllOfThemAreRemoved(Collectible $collection): void
    {
        /** @Given a collection of scalars and objects */
        $mixed = $collection->add(1, new Coupon(code: 'off10'), 2, new Coupon(code: 'off20'), 3);

        /** @When removing several of them */
        $actual = $mixed
            ->remove(element: 1)
            ->remove(element: new Coupon(code: 'OFF10'))
            ->remove(element: new Coupon(code: 'OFF20'));

        /** @Then the others remain, under their keys */
        self::assertSame([2 => 2, 4 => 3], iterator_to_array($actual));
    }

    #[DataProvider('emptyCollectionsDataProvider')]
    public function testAddWhenCollectionIsExtendedTwiceThenBothResultsAreIndependent(Collectible $collection): void
    {
        /** @Given a collection built in several steps */
        $base = $collection->add(1)->add(2, 3)->add()->add(4);

        /** @And a collection that extends it */
        $first = $base->add(5);

        /** @When extending the same collection again */
        $second = $base->add(6)->add(7);

        /** @Then each one holds only its own elements */
        self::assertSame(
            [[1, 2, 3, 4], [1, 2, 3, 4, 5], [1, 2, 3, 4, 6, 7]],
            [iterator_to_array($base), iterator_to_array($first), iterator_to_array($second)]
        );
    }

    public static function emptyCollectionsDataProvider(): array
    {
        return [
            'Lazy'  => [Collection::createLazyFromEmpty()],
            'Eager' => [Collection::createFromEmpty()]
        ];
    }
}
