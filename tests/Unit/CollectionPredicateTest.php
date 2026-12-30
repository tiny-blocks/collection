<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use ArrayIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Collection\Collection;

final class CollectionPredicateTest extends TestCase
{
    public function testHasAnyWhenElementFoundIsNullThenReturnsTrue(): void
    {
        /** @Given a collection that holds an absent price */
        $collection = Collection::createFrom(elements: [30, null]);

        /** @When asking whether a price is absent */
        $actual = $collection->hasAny(predicate: is_null(...));

        /** @Then it is */
        self::assertTrue($actual);
    }

    #[DataProvider('hasAnyDataProvider')]
    public function testHasAnyWhenEagerThenTellsWhetherOneElementSatisfies(array $elements, bool $expected): void
    {
        /** @Given an eager collection of prices */
        $collection = Collection::createFrom(elements: $elements);

        /** @When asking whether one of them is above ten */
        $actual = $collection->hasAny(predicate: static fn(mixed $price): bool => $price > 10);

        /** @Then the answer is the expected one */
        self::assertSame($expected, $actual);
    }

    #[DataProvider('hasOnlyDataProvider')]
    public function testHasOnlyWhenEagerThenTellsWhetherEveryElementSatisfies(array $elements, bool $expected): void
    {
        /** @Given an eager collection of prices */
        $collection = Collection::createFrom(elements: $elements);

        /** @When asking whether all of them are above ten */
        $actual = $collection->hasOnly(predicate: static fn(mixed $price): bool => $price > 10);

        /** @Then the answer is the expected one */
        self::assertSame($expected, $actual);
    }

    public function testHasAnyWhenLazyThenReadStopsAtTheFirstElementThatSatisfies(): void
    {
        /** @Given prices that are read one by one */
        $prices = new ArrayIterator([5, 20, 30]);

        /** @And a lazy collection of them */
        $collection = Collection::createLazyFrom(elements: $prices);

        /** @When asking whether one of them is above ten */
        $actual = $collection->hasAny(predicate: static fn(int $price): bool => $price > 10);

        /** @Then it is */
        self::assertTrue($actual);

        /** @And the prices after it were not read */
        self::assertSame(1, $prices->key());
    }

    public function testHasOnlyWhenLazyThenReadStopsAtTheFirstElementThatDoesNotSatisfy(): void
    {
        /** @Given prices that are read one by one */
        $prices = new ArrayIterator([20, 5, 30]);

        /** @And a lazy collection of them */
        $collection = Collection::createLazyFrom(elements: $prices);

        /** @When asking whether all of them are above ten */
        $actual = $collection->hasOnly(predicate: static fn(int $price): bool => $price > 10);

        /** @Then they are not */
        self::assertFalse($actual);

        /** @And the prices after it were not read */
        self::assertSame(1, $prices->key());
    }

    public static function hasAnyDataProvider(): array
    {
        return [
            'No element'        => [[], false],
            'None satisfies'    => [[5, 6], false],
            'The last one does' => [[5, 20], true]
        ];
    }

    public static function hasOnlyDataProvider(): array
    {
        return [
            'No element'         => [[], true],
            'All satisfy'        => [[20, 30], true],
            'The last does not'  => [[20, 5], false],
            'The first does not' => [[5, 20], false]
        ];
    }
}
