<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Coupon;
use TinyBlocks\Collection\Collectible;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Exceptions\NegativeSliceOffset;
use TinyBlocks\Collection\KeyPreservation;
use TinyBlocks\Collection\Order;

final class CollectionPositionTest extends TestCase
{
    #[DataProvider('positionsDataProvider')]
    public function testGetByWhenKeysAreNotAListThenPositionCounts(
        int $index,
        mixed $expected,
        Collectible $collection
    ): void {
        /** @Given a collection whose keys do not match the positions */

        /** @When retrieving the element at a position */
        $actual = $collection->getBy(index: $index, defaultValueIfNotFound: 'missing');

        /** @Then it is the element at that place of the iteration */
        self::assertSame($expected, $actual);
    }

    public function testElementsWhenLazyThenElementsAreReturnedByKey(): void
    {
        /** @Given a coupon */
        $coupon = new Coupon(code: 'off10');

        /** @And a lazy collection that holds it */
        $collection = Collection::createLazyFrom(elements: ['first' => $coupon]);

        /** @When reading all the elements */
        $actual = $collection->elements();

        /** @Then the coupon itself is returned under its key */
        self::assertSame(['first' => $coupon], $actual);
    }

    public function testElementsWhenEagerThenElementsAreNotSerialized(): void
    {
        /** @Given a date */
        $date = new DateTimeImmutable('2026-01-01T00:00:00Z');

        /** @And an eager collection that holds it, with a gap in the keys */
        $collection = Collection::createFrom(elements: [3 => $date]);

        /** @When reading all the elements */
        $actual = $collection->elements();

        /** @Then the date itself is returned under its key */
        self::assertSame([3 => $date], $actual);
    }

    public function testSliceWhenOffsetIsNegativeThenNegativeSliceOffset(): void
    {
        /** @Given a collection of integers */
        $collection = Collection::createFrom(elements: [1, 2, 3]);

        /** @Then an exception that names the offset is raised */
        $this->expectException(NegativeSliceOffset::class);
        $this->expectExceptionMessage('A slice starts at a zero-based offset, got -2.');

        /** @When slicing from before the first element */
        $collection->slice(offset: -2);
    }

    public function testToJsonWhenKeysAreDiscardedThenKeysInsideRowsRemain(): void
    {
        /** @Given a collection of rows, with a gap in the keys */
        $collection = Collection::createFrom(elements: [2 => ['id' => 1, 'tags' => ['color' => 'red']]]);

        /** @When converting to JSON discarding the keys */
        $actual = $collection->toJson(keyPreservation: KeyPreservation::DISCARD);

        /** @Then only the keys of the collection are gone */
        self::assertSame('[{"id":1,"tags":{"color":"red"}}]', $actual);
    }

    public function testToArrayWhenKeysAreDiscardedThenKeysInsideRowsRemain(): void
    {
        /** @Given a lazy collection of rows, with text keys */
        $collection = Collection::createLazyFrom(elements: ['x' => ['id' => 1], 'y' => ['id' => 2]]);

        /** @When converting to an array discarding the keys */
        $actual = $collection->toArray(keyPreservation: KeyPreservation::DISCARD);

        /** @Then only the keys of the collection are gone */
        self::assertSame([['id' => 1], ['id' => 2]], $actual);
    }

    public function testToArrayWhenKeysRepeatAndAreDiscardedThenEveryElementRemains(): void
    {
        /** @Given a lazy collection whose source yields the same keys twice */
        $collection = Collection::createLazyFromClosure(factory: static function (): Generator {
            yield from ['a1', 'a2'];
            yield from ['b1', 'b2'];
        });

        /** @When converting to an array discarding the keys */
        $actual = $collection->toArray(keyPreservation: KeyPreservation::DISCARD);

        /** @Then no element is lost */
        self::assertSame(['a1', 'a2', 'b1', 'b2'], $actual);
    }

    public static function positionsDataProvider(): array
    {
        $collections = [
            'eager' => Collection::createFrom(elements: ['c' => 3, 'a' => 1, 'b' => 2]),
            'lazy'  => Collection::createLazyFrom(elements: ['c' => 3, 'a' => 1, 'b' => 2])
        ];
        $scenarios = [];

        foreach ($collections as $strategy => $collection) {
            $scenarios = [
                ...$scenarios,
                "First position, $strategy"            => [0, 3, $collection],
                "Last position, $strategy"             => [2, 2, $collection],
                "Position after the end, $strategy"    => [3, 'missing', $collection],
                "Position before the start, $strategy" => [-1, 'missing', $collection],
                "First after sorting, $strategy"       => [0, 1, $collection->sort(order: Order::ASCENDING_VALUE)],
                "Null element, $strategy"              => [0, null, $collection->map(
                    transformations: static fn(int $value): ?int => null
                )],
                "Second after filtering, $strategy"    => [1, 2, $collection->filter(
                    predicates: static fn(int $value): bool => $value < 3
                )]
            ];
        }

        return $scenarios;
    }
}
