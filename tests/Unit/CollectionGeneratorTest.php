<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use Generator;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Test\TinyBlocks\Collection\Models\Basket;
use Test\TinyBlocks\Collection\Models\Labels;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Exceptions\GeneratorAlreadyRead;

final class CollectionGeneratorTest extends TestCase
{
    public function testCountWhenGeneratorIsEmptyThenItCanBeRepeated(): void
    {
        /** @Given a lazy collection over a generator without elements */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [])());

        /** @When invoked twice */
        $first = $collection->count();
        $second = $collection->count();

        /** @Then there are none in both reads */
        self::assertSame([0, 0], [$first, $second]);
    }

    public function testCountWhenGeneratorWasOnlyCountedThenItIsConsumed(): void
    {
        /** @Given a collection that was compared before */
        Collection::createFrom(elements: [1])->equals(other: Collection::createFrom(elements: [2]));

        /** @And a lazy collection over a generator */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2])());

        /** @And whose elements were counted, which does not keep them */
        $collection->count();

        /** @Then an exception indicates that the generator was already read */
        $this->expectException(GeneratorAlreadyRead::class);

        /** @When counting again */
        $collection->count();
    }

    public function testElementsWhenOnlyTheFirstWasReadThenNoneIsMissing(): void
    {
        /** @Given a lazy collection over a generator */
        $collection = Collection::createLazyFrom(
            elements: (static fn(): Generator => yield from ['a' => 1, 'b' => 2])()
        );

        /** @And that was asked twice for no more than its first element */
        $first = [$collection->isEmpty(), $collection->first()];

        /** @When reading the elements */
        $actual = $collection->elements();

        /** @Then they are all there, under their keys */
        self::assertSame(['a' => 1, 'b' => 2], $actual);

        /** @And the earlier answers came from the first one */
        self::assertSame([false, 1], $first);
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

    public function testGetByWhenPositionIsNegativeThenGeneratorIsNotRead(): void
    {
        /** @Given a lazy collection over a generator */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2])());

        /** @And that was asked for a position that cannot exist */
        $missing = $collection->getBy(index: -1, defaultValueIfNotFound: 'none');

        /** @When counting the elements */
        $actual = $collection->count();

        /** @Then they are all there */
        self::assertSame(2, $actual);

        /** @And the default was the answer */
        self::assertSame('none', $missing);
    }

    public function testIterationWhenItIsNestedThenGeneratorWasAlreadyRead(): void
    {
        /** @Given a lazy collection over a generator */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2, 3])());

        /** @Then an exception indicates that the inner loop took the elements of the outer one */
        $this->expectException(GeneratorAlreadyRead::class);

        /** @When a loop reads the collection inside another one */
        $collection->each(actions: static fn(mixed $element): int => $collection->count());
    }

    public function testElementsWhenCallerSkippedTheHeaderThenTheOthersAreRead(): void
    {
        /** @Given a generator whose first element is a header */
        $rows = (static fn(): Generator => yield from ['header', 'first', 'second'])();

        /** @And whose header was skipped by the caller */
        $rows->next();

        /** @And a lazy collection over what is left */
        $collection = Collection::createLazyFrom(elements: $rows)->filter();

        /** @When reading the elements */
        $actual = $collection->elements();

        /** @Then the header is not one of them */
        self::assertSame([1 => 'first', 2 => 'second'], $actual);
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

    public function testElementsWhenSearchStoppedEarlyThenGeneratorWasAlreadyRead(): void
    {
        /** @Given a lazy collection over a generator */
        $collection = Collection::createLazyFrom(elements: (static fn(): Generator => yield from [1, 2, 3, 4])());

        /** @And a search that stopped at the third element */
        $collection->contains(element: 3);

        /** @Then an exception indicates that the first elements are gone */
        $this->expectException(GeneratorAlreadyRead::class);
        $this->expectExceptionMessage('The source of the collection can be read only once.');

        /** @When reading the elements */
        $collection->elements();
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

    public function testElementsWhenCallerReadTheWholeGeneratorThenItWasAlreadyRead(): void
    {
        /** @Given a generator */
        $numbers = (static fn(): Generator => yield from [1, 2])();

        /** @And whose elements were read by the caller */
        iterator_to_array($numbers);

        /** @Then an exception indicates that nothing is left to read */
        $this->expectException(GeneratorAlreadyRead::class);

        /** @When reading them through a lazy collection */
        Collection::createLazyFrom(elements: $numbers)->elements();
    }

    public function testHashCodeWhenCallerReadTheWholeGeneratorThenItWasAlreadyRead(): void
    {
        /** @Given a generator */
        $numbers = (static fn(): Generator => yield from [1, 2])();

        /** @And whose elements were read by the caller */
        iterator_to_array($numbers);

        /** @Then an exception indicates that nothing is left to read */
        $this->expectException(GeneratorAlreadyRead::class);

        /** @When hashing a lazy collection over it */
        Collection::createLazyFrom(elements: $numbers)->hashCode();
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

    public function testEqualsWhenElementComparesItsOwnGeneratorThenItRemainsAvailable(): void
    {
        /** @Given an element that reads its generator to compare itself */
        $labels = Labels::createLazyFrom(elements: (static fn(): Generator => yield from ['fragile', 'heavy'])());

        /** @And a collection holding it */
        $collection = Collection::createFrom(elements: [$labels]);

        /** @And another one with an equal element */
        $other = Collection::createFrom(elements: [Labels::createFrom(elements: ['FRAGILE', 'HEAVY'])]);

        /** @When comparing them twice */
        $actual = [$collection->equals(other: $other), $collection->equals(other: $other)];

        /** @Then both comparisons find them equal */
        self::assertSame([true, true], $actual);

        /** @And the element can still be read */
        self::assertSame(['fragile', 'heavy'], $labels->elements());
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

        /** @Then an exception indicates it */
        $this->expectException(GeneratorAlreadyRead::class);

        /** @When hashing the collection */
        $collection->hashCode();
    }

    public function testIterationWhenCollectionIsHashedMeanwhileThenEveryElementIsRead(): void
    {
        /** @Given the elements read by a loop, by key */
        $read = [];

        /** @And a lazy collection over a generator */
        $collection = Collection::createLazyFrom(
            elements: (static fn(): Generator => yield from ['a' => 1, 'b' => 2, 'c' => 3])()
        );

        /** @When hashing the collection inside the loop */
        foreach ($collection as $key => $element) {
            $read[$key] = [...($read[$key] ?? []), $element];
            $collection->hashCode();
        }

        /** @Then the loop reaches every element once */
        self::assertSame(['a' => [1], 'b' => [2], 'c' => [3]], $read);
    }

    public function testCountWhenGeneratorFailedAtItsFirstElementThenFailureIsNotHidden(): void
    {
        /** @Given a lazy collection over a generator that fails before the first element */
        $collection = Collection::createLazyFrom(elements: (static function (): Generator {
            yield throw new RuntimeException(message: 'connection lost');
        })());

        try {
            /** @And whose first read fails */
            $collection->isEmpty();
        } catch (RuntimeException $failure) {
            self::assertSame('connection lost', $failure->getMessage());
        }

        /** @Then the collection does not pretend to be empty */
        $this->expectExceptionMessage('Cannot get return value of a generator that hasn\'t returned');

        /** @When counting the elements */
        $collection->count();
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
