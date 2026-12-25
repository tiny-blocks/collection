<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection;

use Error;
use Generator;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Test\TinyBlocks\Collection\Models\Basket;
use TinyBlocks\Collection\Collection;

final class CollectionGeneratorTest extends TestCase
{
    public function testCountWhenGeneratorWasOnlyCountedThenItIsConsumed(): void
    {
        /** @Given a collection that was compared before */
        Collection::createFrom(elements: [1])->equals(other: Collection::createFrom(elements: [2]));

        /** @And a lazy collection over a generator */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2])());

        /** @And whose elements were counted, which does not keep them */
        $collection->count();

        /** @Then an error indicates that the generator was already read */
        $this->expectException(Error::class);

        /** @When counting again */
        $collection->count();
    }

    public function testHashCodeWhenSourceIsAGeneratorThenElementsRemain(): void
    {
        /** @Given a lazy collection over a generator */
        $collection = Collection::createLazyFrom(
            elements: (static fn(): Generator => yield from ['a' => 1, 'b' => 2])()
        );

        /** @And its hash */
        $hash = $collection->hashCode();

        /** @When reading the elements */
        $actual = $collection->elements();

        /** @Then they are all there, under their keys */
        self::assertSame(['a' => 1, 'b' => 2], $actual);

        /** @And the hash is the same as before */
        self::assertSame($hash, $collection->hashCode());
    }

    public function testHashCodeWhenGeneratorIsEmptyThenCollectionRemainsUsable(): void
    {
        /** @Given a lazy collection over a generator without elements */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [])());

        /** @And that was already hashed */
        $collection->hashCode();

        /** @When counting the elements */
        $actual = $collection->count();

        /** @Then there are none */
        self::assertSame(0, $actual);
    }

    public function testContainsWhenElementIsOverAGeneratorThenThatElementRemains(): void
    {
        /** @Given a lazy collection over a generator */
        $element = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2])());

        /** @And a collection that holds it */
        $collection = Collection::createFrom(elements: [$element]);

        /** @When looking for an equal collection */
        $actual = $collection->contains(element: Collection::createFrom(elements: [1, 2]));

        /** @Then it is found */
        self::assertTrue($actual);

        /** @And its elements remain */
        self::assertSame(2, $element->count());
    }

    public function testEqualsWhenValueObjectHoldsAGeneratorThenItRemainsAvailable(): void
    {
        /** @Given a value object that holds a lazy collection over a generator */
        $basket = new Basket(
            contents: Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2])())
        );

        /** @And another one with the same elements */
        $other = new Basket(contents: Collection::createFrom(elements: [1, 2]));

        /** @When comparing and hashing it repeatedly */
        $actual = [$basket->equals(other: $other), $other->equals(other: $basket), $basket->hashCode()];

        /** @Then both comparisons find it equal, and the hash agrees */
        self::assertSame([true, true, $other->hashCode()], $actual);

        /** @And the elements remain */
        self::assertSame(2, $basket->contents->count());
    }

    public function testHashCodeWhenAnotherCollectionReadsTheGeneratorThenBothRemain(): void
    {
        /** @Given a lazy collection over a generator */
        $source = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2])());

        /** @And a collection derived from it, merged with a generator of its own */
        $derived = $source
            ->map(transformations: static fn(int $value): int => ($value * 10))
            ->merge(other: Collection::createLazyFrom(elements: (static fn(): Generator => yield 3)()));

        /** @And that was already hashed */
        $derived->hashCode();

        /** @When counting the elements of both */
        $actual = [$source->count(), $derived->count()];

        /** @Then no element is missing */
        self::assertSame([2, 3], $actual);
    }

    public function testEqualsWhenOnlyTheFirstElementWasReadThenEveryElementIsCompared(): void
    {
        /** @Given a lazy collection over a generator */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2])());

        /** @And whose first element was read */
        $collection->first();

        /** @When comparing it with a collection that has both elements */
        $actual = $collection->equals(other: Collection::createFrom(elements: [1, 2]));

        /** @Then they are equal */
        self::assertTrue($actual);
    }

    public function testHashCodeWhenGeneratorWasAlreadyConsumedThenItIsNotTakenAsEmpty(): void
    {
        /** @Given a lazy collection over a generator */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2])());

        /** @And whose elements were already consumed */
        $collection->count();

        /** @Then an error indicates it */
        $this->expectException(Error::class);

        /** @When hashing the collection */
        $collection->hashCode();
    }

    public function testCountWhenGeneratorFailedDuringAComparisonThenFailureIsNotHidden(): void
    {
        /** @Given a lazy collection over a generator that fails after the first element */
        $collection = Collection::createLazyFrom(elements: (static function (): Generator {
            yield 1;

            throw new RuntimeException(message: 'connection lost');
        })());

        try {
            /** @And whose hash fails */
            $collection->hashCode();
        } catch (RuntimeException $failure) {
            self::assertSame('connection lost', $failure->getMessage());
        }

        /** @Then the collection does not pretend to be complete */
        $this->expectExceptionMessage('Cannot get return value of a generator that hasn\'t returned');

        /** @When counting the elements */
        $collection->count();
    }

    public function testEqualsWhenElementsDifferThenGeneratorIsReadOnlyUpToTheDifference(): void
    {
        /** @Given the elements read from a generator */
        $read = [];

        /** @And a lazy collection over that generator */
        $collection = Collection::createLazyFrom(elements: (static function () use (&$read): Generator {
            foreach (range(1, 5) as $element) {
                $read[] = $element;

                yield $element;
            }
        })());

        /** @And that was compared with a collection that differs in the second element */
        $collection->equals(other: Collection::createFrom(elements: [1, 9, 9]));

        /** @And compared again with one that differs in the first */
        $collection->equals(other: Collection::createFrom(elements: [9, 9, 9]));

        /** @And the elements read by both comparisons */
        $readByComparison = $read;

        /** @When reading the elements */
        $actual = $collection->elements();

        /** @Then every element is there */
        self::assertSame([1, 2, 3, 4, 5], $actual);

        /** @And the comparisons stopped at the difference */
        self::assertSame([1, 2], $readByComparison);

        /** @And nothing was read twice */
        self::assertSame([1, 2, 3, 4, 5], $read);
    }
}
