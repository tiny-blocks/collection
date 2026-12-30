<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use ArrayIterator;
use NoRewindIterator;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Orchard;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Exceptions\GeneratorAlreadyRead;

final class CollectionSingleReadTest extends TestCase
{
    public function testEqualsWhenSourceIsAStatementThenItsRowsRemain(): void
    {
        /** @Given a lazy collection over the rows of a statement */
        $collection = Collection::createLazyFrom(elements: Orchard::create()->fruits());

        /** @And that was compared with an equal one */
        $isEqual = $collection->equals(other: Collection::createFrom(elements: ['pear', 'fig']));

        /** @When reading the elements */
        $actual = $collection->elements();

        /** @Then every row is there */
        self::assertSame(['pear', 'fig'], $actual);

        /** @And the comparison read them too */
        self::assertTrue($isEqual);
    }

    public function testCountWhenStatementWasCountedThenItWasAlreadyRead(): void
    {
        /** @Given a lazy collection over the rows of a statement */
        $collection = Collection::createLazyFrom(elements: Orchard::create()->fruits());

        /** @And whose rows were counted */
        $collection->count();

        /** @Then an exception indicates that the source was already read */
        $this->expectException(GeneratorAlreadyRead::class);
        $this->expectExceptionMessage('The source of the collection can be read only once.');

        /** @When counting again */
        $collection->count();
    }

    public function testElementsWhenAClosureRunsTheQueryThenItCanBeRepeated(): void
    {
        /** @Given an orchard whose fruits are in a database */
        $orchard = Orchard::create();

        /** @And a lazy collection over a closure that runs the query */
        $collection = Collection::createLazyFromClosure(factory: static fn(): PDOStatement => $orchard->fruits());

        /** @When invoked twice */
        $first = $collection->elements();
        $second = $collection->elements();

        /** @Then both reads give every row */
        self::assertSame([['pear', 'fig'], ['pear', 'fig']], [$first, $second]);
    }

    public function testCountWhenNoRewindIteratorWasCountedThenItWasAlreadyRead(): void
    {
        /** @Given a lazy collection over an iterator that does not rewind */
        $collection = Collection::createLazyFrom(
            elements: new NoRewindIterator(iterator: new ArrayIterator(array: ['pear', 'fig']))
        );

        /** @And whose elements were counted */
        $collection->count();

        /** @Then an exception indicates that the source was already read */
        $this->expectException(GeneratorAlreadyRead::class);

        /** @When counting again */
        $collection->count();
    }

    public function testElementsWhenOnlyTheFirstRowWasAskedForThenNoneIsMissing(): void
    {
        /** @Given a lazy collection over the rows of a statement */
        $collection = Collection::createLazyFrom(elements: Orchard::create()->fruits());

        /** @And that was asked for no more than its first row */
        $first = [$collection->isEmpty(), $collection->first(), $collection->first()];

        /** @When reading the elements */
        $actual = $collection->elements();

        /** @Then every row is there */
        self::assertSame(['pear', 'fig'], $actual);

        /** @And the earlier answers came from the first one */
        self::assertSame([false, 'pear', 'pear'], $first);
    }
}
