<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use DateTime;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\CurrencyMismatch;
use Test\TinyBlocks\Collection\Models\Dragon;
use Test\TinyBlocks\Collection\Models\Fare;
use Test\TinyBlocks\Collection\Models\Grade;
use Test\TinyBlocks\Collection\Models\Player;
use Test\TinyBlocks\Collection\Models\Priority;
use Test\TinyBlocks\Collection\Models\Release;
use Test\TinyBlocks\Collection\Models\Season;
use Test\TinyBlocks\Collection\Models\Shelf;
use Test\TinyBlocks\Collection\Models\Status;
use Test\TinyBlocks\Collection\Models\Team;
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

    public function testSortWhenCompareToRaisesThenExceptionReachesTheCaller(): void
    {
        /** @Given fares in two currencies, which refuse to be compared */
        $collection = Collection::createFrom(elements: [
            new Fare(cents: 500, currency: 'BRL'),
            new Fare(cents: 300, currency: 'USD')
        ]);

        /** @Then the exception of the element is raised */
        $this->expectException(CurrencyMismatch::class);

        /** @When sorting them by value and reading the result */
        $collection->sort(order: Order::ASCENDING_VALUE)->count();
    }

    #[DataProvider('comparableObjectsDataProvider')]
    public function testSortWhenElementsDeclareCompareToThenItDecidesTheOrder(
        Order $order,
        array $elements,
        array $expected
    ): void {
        /** @Given a collection of objects that compare themselves with each other */
        $collection = Collection::createFrom(elements: $elements);

        /** @When sorting them by value without a comparator */
        $actual = $collection->sort(order: $order);

        /** @Then their own comparison decides the order, and each one keeps its key */
        self::assertSame($expected, array_keys($actual->elements()));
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

    #[DataProvider('enumsDataProvider')]
    public function testSortWhenElementsAreCasesOfOneEnumThenOrderIsTheOneOfTheirValues(
        Order $order,
        array $elements,
        array $expected
    ): void {
        /** @Given a collection of cases of one enum */
        $collection = Collection::createFrom(elements: $elements);

        /** @When sorting them by value without a comparator */
        $actual = $collection->sort(order: $order);

        /** @Then the values of the cases decide the order, and each one keeps its key */
        self::assertSame($expected, $actual->elements());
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

    public static function enumsDataProvider(): array
    {
        return [
            'Integers from the lowest'      => [
                Order::ASCENDING_VALUE,
                ['a' => Status::PENDING, 'b' => Status::PAID, 'c' => Status::PENDING],
                ['a' => Status::PENDING, 'c' => Status::PENDING, 'b' => Status::PAID]
            ],
            'Integers from the greatest'    => [
                Order::DESCENDING_VALUE,
                ['a' => Status::PAID, 'b' => Status::PENDING, 'c' => Status::PAID],
                ['a' => Status::PAID, 'c' => Status::PAID, 'b' => Status::PENDING]
            ],
            'Texts in alphabetical order'   => [
                Order::ASCENDING_VALUE,
                [Priority::NORMAL, Priority::LOW, Priority::HIGH],
                [2 => Priority::HIGH, 0 => Priority::NORMAL, 1 => Priority::LOW]
            ],
            'Texts in reverse alphabetical' => [
                Order::DESCENDING_VALUE,
                [Priority::NORMAL, Priority::LOW, Priority::HIGH],
                [1 => Priority::LOW, 0 => Priority::NORMAL, 2 => Priority::HIGH]
            ]
        ];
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
            'Integers'                        => [[3, 1, 2, 1]],
            'Numeric text'                    => [['10', '9', '1e1', 'a', '10']],
            'Mixed scalars'                   => [[true, 'a', null, 0, 1.5, false, '1']],
            'Not a number'                    => [[NAN, 1, 3, NAN, 2]],
            'Arrays'                          => [[['a' => 1], ['b' => 1], ['a' => 0], [1, 2]]],
            'Null and integers'               => [[2, null, 1]],
            'Dates'                           => [[
                new DateTimeImmutable('2026-01-02T00:00:00Z'),
                new DateTimeImmutable('2026-01-02T03:00:00+03:00'),
                new DateTime('2026-01-01T00:00:00Z')
            ]],
            'Enum cases and null'             => [[Status::PAID, null, Status::PENDING]],
            'Enums without a value'           => [[Season::WINTER, Season::SUMMER, Season::WINTER]],
            'Enums of two types'              => [[Status::PAID, Priority::LOW, Status::PENDING]],
            'Objects without a comparison'    => [[
                new Dragon(name: 'Smaug', description: 'gold'),
                new Dragon(name: 'Norbert', description: 'green')
            ]],
            'Comparable objects and null'     => [[
                new Release(name: 'a', number: 2),
                null,
                new Release(name: 'b', number: 1)
            ]],
            'Comparison that returns a text'  => [[
                new Grade(letter: 'B', points: 1),
                new Grade(letter: 'A', points: 2)
            ]],
            'Comparison that is static'       => [[new Shelf(number: 2), new Shelf(number: 1)]],
            'Comparisons of two classes'      => [[
                new Team(name: 'b', points: 1),
                new Player(name: 'a', points: 2),
                new Team(name: 'a', points: 3)
            ]]
        ];
    }

    public static function comparableObjectsDataProvider(): array
    {
        $tied = new Release(name: 'd', number: 1);
        $first = new Release(name: 'e', number: 1);
        $second = new Release(name: 'a', number: 2);
        $third = new Release(name: 'b', number: 10);

        return [
            'From the lowest'           => [Order::ASCENDING_VALUE, [$third, $first, $tied, $second], [1, 2, 3, 0]],
            'From the greatest'         => [Order::DESCENDING_VALUE, [$first, $tied, $third, $second], [2, 3, 0, 1]],
            'Comparison from a trait'   => [
                Order::ASCENDING_VALUE,
                [new Player(name: 'a', points: 2), new Player(name: 'b', points: 1)],
                [1, 0]
            ]
        ];
    }
}
