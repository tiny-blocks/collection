<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Badge;
use Test\TinyBlocks\Collection\Models\Carriers;
use Test\TinyBlocks\Collection\Models\Countdown;
use Test\TinyBlocks\Collection\Models\PostalCode;
use Test\TinyBlocks\Collection\Models\Tags;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\KeyPreservation;
use TinyBlocks\Mapper\Mapper;
use WeakMap;

final class CollectionConversionTest extends TestCase
{
    public function testToArrayWhenKeysAreDiscardedThenCodecIsNotUsed(): void
    {
        /** @Given a typed collection that is written as one text */
        $tags = Tags::createFrom(elements: ['first' => 'new', 'second' => 'sale']);

        /** @When it is converted without its keys */
        $actual = $tags->toArray(keyPreservation: KeyPreservation::DISCARD);

        /** @Then the result is a list of the elements */
        self::assertSame(['new', 'sale'], $actual);
    }

    public function testToArrayWhenClassDeclaresACodecThenItIsReadBack(): void
    {
        /** @Given a typed collection that is written as one text */
        $tags = Tags::createFrom(elements: ['new', 'sale']);

        /** @When it is converted */
        $actual = $tags->toArray();

        /** @Then its codec is used */
        self::assertSame(['new,sale'], $actual);

        /** @And the mapper builds the same collection from it */
        self::assertTrue($tags->equals(other: Mapper::create()->toObject(type: Tags::class, source: $actual)));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testToArrayWhenElementsArePlainThenMapperIsNotLoaded(): void
    {
        /** @Given a collection of scalars and an absent value */
        $collection = Collection::createFrom(elements: ['DHL', 1, null, 1.5, true]);

        /** @When it is converted */
        $actual = $collection->toArray();

        /** @Then the elements are the same */
        self::assertSame(['DHL', 1, null, 1.5, true], $actual);

        /** @And nothing was loaded to serialize them */
        self::assertFalse(class_exists(Mapper::class, false));
    }

    public function testDiscardingKeysWhenKeysRepeatThenEveryElementIsKept(): void
    {
        /** @Given a lazy collection that yields the same key twice */
        $collection = Collection::createLazyFromClosure(factory: static function (): Generator {
            yield 'carrier' => 'DHL';
            yield 'carrier' => 'UPS';
        });

        /** @When its keys are discarded */
        $actual = $collection->discardingKeys();

        /** @Then no element replaces another */
        self::assertSame(['DHL', 'UPS'], $actual->elements());
    }

    public function testDiscardingKeysWhenTypedCollectionThenTypeIsPreserved(): void
    {
        /** @Given a typed collection with text keys */
        $carriers = Carriers::createFrom(elements: ['first' => 'DHL', 'second' => 'UPS']);

        /** @When its keys are discarded */
        $actual = $carriers->discardingKeys();

        /** @Then it has the same type */
        self::assertInstanceOf(Carriers::class, $actual);

        /** @And equal elements */
        self::assertTrue($carriers->equals(other: $actual));
    }

    public function testJsonEncodeWhenCollectionIsNestedThenElementsAreWritten(): void
    {
        /** @Given a collection inside an array */
        $order = ['items' => Collection::createFrom(elements: [1, 2])];

        /** @When it is encoded */
        $actual = json_encode($order);

        /** @Then its elements are in the JSON */
        self::assertSame('{"items":[1,2]}', $actual);
    }

    #[DataProvider('mixedElementsDataProvider')]
    public function testToArrayWhenObjectFollowsScalarsThenKeysAndOrderAreKept(Collection $collection): void
    {
        /** @When a collection of texts and a postal code is converted */
        $actual = $collection->toArray();

        /** @Then the postal code is serialized and nothing else changes */
        self::assertSame(['city' => 'Rio', 'code' => '20000', 'state' => 'RJ'], $actual);
    }

    public function testToArrayWhenSubclassHasItsOwnIteratorThenElementsAreThoseHeld(): void
    {
        /** @Given a collection whose iterator gives the elements backwards */
        $countdown = Countdown::createFrom(elements: [1, 2, 3]);

        /** @When it is converted */
        $actual = $countdown->toArray();

        /** @Then the elements come in the order they are held */
        self::assertSame([1, 2, 3], $actual);
    }

    public function testDiscardingKeysWhenLazyThenOnlyTheElementsThatAreNeededAreRead(): void
    {
        /** @Given a lazy collection that fails after its first element */
        $collection = Collection::createLazyFromClosure(factory: static function (): Generator {
            yield 'carrier' => 'DHL';
            self::fail('Only the first element is needed.');
        });

        /** @When the first one is read without the keys */
        $actual = $collection->discardingKeys()->first();

        /** @Then the others are not read */
        self::assertSame('DHL', $actual);
    }

    public function testDiscardingKeysWhenAnotherOperationFollowsThenItReceivesTheNewKeys(): void
    {
        /** @Given a collection with text keys */
        $collection = Collection::createFrom(elements: ['first' => 'DHL', 'second' => 'UPS']);

        /** @When its keys are discarded before joining each key and element */
        $actual = $collection
            ->discardingKeys()
            ->map(transformations: static fn(string $carrier, int $position): array => [$position, $carrier]);

        /** @Then the keys are the positions */
        self::assertSame([[0, 'DHL'], [1, 'UPS']], $actual->elements());
    }

    public function testDiscardingKeysWhenElementsWereFilteredThenJsonOfTheHolderHasAList(): void
    {
        /** @Given a collection that lost its first element */
        $collection = Collection::createFrom(elements: [1, 20, 30])
            ->filter(predicates: static fn(int $price): bool => $price > 10);

        /** @When its keys are discarded inside an object */
        $actual = json_encode((object)['prices' => $collection->discardingKeys()]);

        /** @Then the prices are written as a list */
        self::assertSame('{"prices":[20,30]}', $actual);
    }

    public function testJsonEncodeWhenElementHidesItsStateThenItIsWrittenAsItIsWrittenAlone(): void
    {
        /** @Given a badge, whose code is private */
        $badge = new Badge(code: 'secret');

        /** @When a collection of badges is encoded */
        $actual = json_encode(Collection::createFrom(elements: [$badge]));

        /** @Then the code is not in the JSON */
        self::assertSame('[{}]', $actual);
    }

    public function testToArrayWhenLazyElementsAreObjectsThenEachOneIsReleasedAfterItIsSerialized(): void
    {
        /** @Given a record of the dates that are in memory */
        $alive = new WeakMap();

        /** @And a lazy collection that tells how many there are before it creates each one */
        $collection = Collection::createLazyFromClosure(factory: static function () use ($alive): Generator {
            for ($day = 1; $day <= 9; $day++) {
                yield count($alive);
                $date = new DateTimeImmutable('2026-01-01');
                $alive[$date] = $day;
                yield $date;
                unset($date);
            }
        });

        /** @When it is converted */
        $actual = $collection->toArray();

        /** @Then the dates do not accumulate */
        self::assertLessThanOrEqual(2, max([0, ...array_filter($actual, is_int(...))]));
    }

    public static function mixedElementsDataProvider(): array
    {
        $elements = ['city' => 'Rio', 'code' => new PostalCode(value: '20000'), 'state' => 'RJ'];

        return [
            'Lazy'                    => [Collection::createLazyFrom(elements: $elements)],
            'Eager'                   => [Collection::createFrom(elements: $elements)],
            'Lazy over a generator'   => [Collection::createLazyFrom(
                elements: (static fn(): Generator => yield from $elements)()
            )],
            'Lazy with repeated keys' => [Collection::createLazyFromClosure(
                factory: static function () use ($elements): Generator {
                    yield 'city' => 'Niteroi';
                    yield from $elements;
                }
            )]
        ];
    }
}
