<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Basket;
use Test\TinyBlocks\Collection\Models\Carriers;
use Test\TinyBlocks\Collection\Models\Category;
use Test\TinyBlocks\Collection\Models\Coupon;
use Test\TinyBlocks\Collection\Models\PostalCode;
use Test\TinyBlocks\Collection\Models\Sku;
use Test\TinyBlocks\Collection\Models\Status;
use TinyBlocks\Collection\Collection;

final class CollectionHashTest extends TestCase
{
    #[DataProvider('distinctElementsDataProvider')]
    public function testHashCodeWhenElementsDifferThenHashesDiffer(array $first, array $second): void
    {
        /** @Given a collection */
        $collection = Collection::createFrom(elements: $first);

        /** @When it is hashed */
        $actual = $collection->hashCode();

        /** @Then the hash is not the one of a collection with other elements */
        self::assertNotSame(Collection::createFrom(elements: $second)->hashCode(), $actual);
    }

    public function testHashCodeWhenElementOnlyDeclaresEqualsThenOnlyItsClassCounts(): void
    {
        /** @Given a collection of coupons, which declare no hash */
        $collection = Collection::createFrom(elements: [new Coupon(code: 'off10')]);

        /** @When it is hashed */
        $actual = $collection->hashCode();

        /** @Then every coupon contributes the same, so equal ones never differ */
        self::assertSame(Collection::createFrom(elements: [new Coupon(code: 'off20')])->hashCode(), $actual);
    }

    public function testHashCodeWhenDifferenceIsInTheLastNestedValueReadThenHashesDiffer(): void
    {
        /** @Given a row that holds as many nested values as a hash reads */
        $row = array_fill(0, 999, ['same']);

        /** @And another row that differs in the last of them */
        $other = [...array_fill(0, 998, ['same']), ['different']];

        /** @When both are hashed */
        $actual = Collection::createFrom(elements: [$row])->hashCode();

        /** @Then the difference is seen */
        self::assertNotSame(Collection::createFrom(elements: [$other])->hashCode(), $actual);
    }

    public function testEqualsWhenValueObjectsHoldEqualCollectionsThenValueObjectsAreEqual(): void
    {
        /** @Given a value object that holds a collection */
        $basket = new Basket(contents: Collection::createFrom(elements: [new Sku(code: 'a1'), 2]));

        /** @And another that holds a collection built in another way */
        $other = new Basket(contents: Collection::createFrom(elements: [new Sku(code: 'A1')])->add(2));

        /** @When comparing them */
        $actual = $basket->equals(other: $other);

        /** @Then they are equal */
        self::assertTrue($actual);

        /** @And they share the same hash */
        self::assertSame($other->hashCode(), $basket->hashCode());
    }

    public function testEqualsWhenValueObjectsHoldDifferentCollectionsThenValueObjectsDiffer(): void
    {
        /** @Given a value object that holds a collection */
        $basket = new Basket(contents: Collection::createFrom(elements: ['00123']));

        /** @And another that holds a collection with another element */
        $other = new Basket(contents: Collection::createFrom(elements: ['123']));

        /** @When comparing them */
        $actual = $basket->equals(other: $other);

        /** @Then they are different */
        self::assertFalse($actual);

        /** @And their hashes differ */
        self::assertNotSame($other->hashCode(), $basket->hashCode());
    }

    public function testHashCodeWhenKeysAndClassDifferThenHashIsTheSameAsForEqualCollections(): void
    {
        /** @Given a collection with text keys */
        $collection = Collection::createLazyFrom(elements: ['x' => 'DHL', 'y' => 'UPS']);

        /** @When it is hashed */
        $actual = $collection->hashCode();

        /** @Then the hash is the one of an equal collection of another class */
        self::assertSame(Carriers::createFrom(elements: ['DHL', 'UPS'])->hashCode(), $actual);
    }

    public function testHashCodeWhenDifferenceIsAfterTheLastNestedValueReadThenHashesAreTheSame(): void
    {
        /** @Given a row that holds one nested value more than a hash reads */
        $row = array_fill(0, 1000, ['same']);

        /** @And another row that differs only in that one */
        $other = [...array_fill(0, 999, ['same']), ['different']];

        /** @When both are hashed */
        $actual = Collection::createFrom(elements: [$row])->hashCode();

        /** @Then the hash is the same, so its cost has a limit */
        self::assertSame(Collection::createFrom(elements: [$other])->hashCode(), $actual);
    }

    public static function distinctElementsDataProvider(): array
    {
        $loop = new Category(name: 'first');
        $loop->parent = $loop;

        $other = new Category(name: 'second');
        $other->parent = $other;

        return [
            'Size'                 => [[1], [1, 1]],
            'Order'                => [[1, 2], [2, 1]],
            'Empty'                => [[], [null]],
            'Text and integer'     => [['1'], [1]],
            'Floats'               => [[1.0e-20], [2.0e-20]],
            'Array values'         => [[['a' => 1]], [['a' => 2]]],
            'Array keys'           => [[['a' => 1]], [['b' => 1]]],
            'Nesting'              => [[[[1], 2]], [[[1, 2]]]],
            'End of the nesting'   => [[[1]], [[], 0, 1]],
            'Place of the nesting' => [[[1, [2]]], [[[2], 1]]],
            'Enum cases'           => [[Status::PAID], [Status::PENDING]],
            'Own hash'             => [[new Sku(code: 'a1')], [new Sku(code: 'a2')]],
            'Classes'              => [[new PostalCode(value: 'a1')], [(object)['value' => 'a1']]],
            'Plain state'          => [[new PostalCode(value: '00123')], [new PostalCode(value: '123')]],
            'Moments'              => [
                [new DateTimeImmutable('2026-01-01T00:00:00.000001Z')],
                [new DateTimeImmutable('2026-01-01T00:00:00.000002Z')]
            ],
            'Nested collections'   => [
                [Collection::createFrom(elements: [1])],
                [Collection::createFrom(elements: [2])]
            ],
            'Cycles'               => [[$loop], [$other]]
        ];
    }
}
