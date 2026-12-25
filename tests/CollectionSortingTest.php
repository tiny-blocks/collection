<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection;

use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Status;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Order;

final class CollectionSortingTest extends TestCase
{
    #[DataProvider('ordersDataProvider')]
    public function testSortWhenKeysRepeatThenEveryElementIsKept(Order $order, array $expected): void
    {
        /** @Given a lazy collection whose source yields the same keys twice */
        $collection = Collection::createLazyFromClosure(factory: static function (): Generator {
            yield from ['a' => 3, 'b' => 1];
            yield from ['b' => 4, 'a' => 2];
        });

        /** @When sorting it */
        $sorted = $collection->sort(order: $order);

        /** @Then every element is there, with its own key */
        self::assertSame($expected, $sorted->reduce(
            accumulator: static fn(array $values, int $value): array => [...$values, $value],
            initial: []
        ));
    }

    #[DataProvider('valuesDataProvider')]
    public function testSortWhenNoComparatorThenOrderIsTheOneOfTheSpaceshipOperator(array $elements): void
    {
        /** @Given a collection of values */
        $collection = Collection::createFrom(elements: $elements);

        /** @When sorting them by value without a comparator */
        $actual = $collection->sort(order: Order::ASCENDING_VALUE);

        /** @Then the order is the one given by an explicit spaceship comparator */
        self::assertSame(
            array_keys($collection->sort(
                order: Order::ASCENDING_VALUE,
                comparator: static fn(mixed $first, mixed $second): int => ($first <=> $second)
            )->elements()),
            array_keys($actual->elements())
        );
    }

    #[DataProvider('valuesDataProvider')]
    public function testSortWhenDescendingWithoutComparatorThenOrderIsTheReversedSpaceship(array $elements): void
    {
        /** @Given a collection of values */
        $collection = Collection::createFrom(elements: $elements);

        /** @When sorting them from the highest value without a comparator */
        $actual = $collection->sort(order: Order::DESCENDING_VALUE);

        /** @Then the order is the one given by an explicit spaceship comparator */
        self::assertSame(
            array_keys($collection->sort(
                order: Order::DESCENDING_VALUE,
                comparator: static fn(mixed $first, mixed $second): int => ($first <=> $second)
            )->elements()),
            array_keys($actual->elements())
        );
    }

    public static function ordersDataProvider(): array
    {
        return [
            'Ascending key'    => [Order::ASCENDING_KEY, [3, 2, 1, 4]],
            'Descending key'   => [Order::DESCENDING_KEY, [1, 4, 3, 2]],
            'Ascending value'  => [Order::ASCENDING_VALUE, [1, 2, 3, 4]],
            'Descending value' => [Order::DESCENDING_VALUE, [4, 3, 2, 1]]
        ];
    }

    public static function valuesDataProvider(): array
    {
        return [
            'Integers'          => [[3, 1, 2, 1]],
            'Numeric text'      => [['10', '9', '1e1', 'a', '10']],
            'Mixed scalars'     => [[true, 'a', null, 0, 1.5, false, '1']],
            'Not a number'      => [[NAN, 1, 3, NAN, 2]],
            'Enums'             => [[Status::PENDING, Status::PAID, Status::PENDING, Status::PAID]],
            'Arrays'            => [[['a' => 1], ['b' => 1], ['a' => 0], [1, 2]]],
            'Null and integers' => [[2, null, 1]]
        ];
    }
}
