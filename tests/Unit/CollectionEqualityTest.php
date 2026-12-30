<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use ArrayObject;
use BcMath\Number;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use SplFileInfo;
use SplQueue;
use stdClass;
use Test\TinyBlocks\Collection\Models\Badge;
use Test\TinyBlocks\Collection\Models\Basket;
use Test\TinyBlocks\Collection\Models\Carriers;
use Test\TinyBlocks\Collection\Models\Category;
use Test\TinyBlocks\Collection\Models\Countdown;
use Test\TinyBlocks\Collection\Models\Coupon;
use Test\TinyBlocks\Collection\Models\Deadline;
use Test\TinyBlocks\Collection\Models\Dragon;
use Test\TinyBlocks\Collection\Models\Envelope;
use Test\TinyBlocks\Collection\Models\Holiday;
use Test\TinyBlocks\Collection\Models\Labels;
use Test\TinyBlocks\Collection\Models\Locker;
use Test\TinyBlocks\Collection\Models\PostalCode;
use Test\TinyBlocks\Collection\Models\Reading;
use Test\TinyBlocks\Collection\Models\Reference;
use Test\TinyBlocks\Collection\Models\Release;
use Test\TinyBlocks\Collection\Models\SealedLabel;
use Test\TinyBlocks\Collection\Models\Shade;
use Test\TinyBlocks\Collection\Models\Sku;
use Test\TinyBlocks\Collection\Models\Status;
use TinyBlocks\Collection\Collection;

final class CollectionEqualityTest extends TestCase
{
    #[DataProvider('equalElementsDataProvider')]
    public function testContainsWhenElementIsEqualThenElementIsFound(mixed $first, mixed $second): void
    {
        /** @Given a collection holding one element */
        $collection = Collection::createFrom(elements: ['other', $first]);

        /** @When an equal element is looked for */
        $actual = $collection->contains(element: $second);

        /** @Then it is found */
        self::assertTrue($actual);
    }

    #[DataProvider('equalElementsDataProvider')]
    public function testRemoveWhenElementIsEqualThenElementIsRemoved(mixed $first, mixed $second): void
    {
        /** @Given a collection holding one element */
        $collection = Collection::createFrom(elements: [$first]);

        /** @When an equal element is removed */
        $actual = $collection->remove(element: $second);

        /** @Then nothing remains */
        self::assertTrue($actual->isEmpty());
    }

    #[DataProvider('differentElementsDataProvider')]
    public function testRemoveWhenElementIsDifferentThenElementRemains(mixed $first, mixed $second): void
    {
        /** @Given a collection holding one element */
        $collection = Collection::createFrom(elements: [$first]);

        /** @When a different element is removed */
        $actual = $collection->remove(element: $second);

        /** @Then the element remains */
        self::assertSame([$first], $actual->elements());
    }

    #[DataProvider('equalElementsDataProvider')]
    public function testHashCodeWhenElementsAreEqualThenHashesAreTheSame(mixed $first, mixed $second): void
    {
        /** @Given a collection holding one element */
        $collection = Collection::createFrom(elements: [$first]);

        /** @When it is hashed */
        $actual = $collection->hashCode();

        /** @Then the hash is the one of a collection holding an equal element */
        self::assertSame(Collection::createFrom(elements: [$second])->hashCode(), $actual);
    }

    #[DataProvider('differentElementsDataProvider')]
    public function testContainsWhenElementIsDifferentThenElementIsNotFound(mixed $first, mixed $second): void
    {
        /** @Given a collection holding one element */
        $collection = Collection::createFrom(elements: [$first]);

        /** @When a different element is looked for */
        $actual = $collection->contains(element: $second);

        /** @Then it is not found */
        self::assertFalse($actual);
    }

    public function testContainsWhenObjectIsLazyThenItIsInitializedAndFound(): void
    {
        /** @Given an object that is initialized on first use */
        $lazy = new ReflectionClass(PostalCode::class)->newLazyGhost(
            static function (PostalCode $code): void {
                $code->__construct(value: '00123');
            }
        );

        /** @And a collection holding it */
        $collection = Collection::createFrom(elements: [$lazy]);

        /** @When an object with the same value is looked for */
        $actual = $collection->contains(element: new PostalCode(value: '00123'));

        /** @Then it is found */
        self::assertTrue($actual);
    }

    public function testContainsWhenNumberDiffersThenObjectsInsideAreNotCompared(): void
    {
        /** @Given a collection of an envelope whose label refuses to be compared */
        $collection = Collection::createFrom(elements: [new Envelope(label: new SealedLabel(), number: 1)]);

        /** @When looking for an envelope with another number */
        $actual = $collection->contains(element: new Envelope(label: new SealedLabel(), number: 2));

        /** @Then it is not found, and the labels were left alone */
        self::assertFalse($actual);
    }

    #[DataProvider('equalElementsDataProvider')]
    public function testEqualsWhenElementsAreEqualThenCollectionsAreEqualBothWays(mixed $first, mixed $second): void
    {
        /** @Given a collection holding one element */
        $collection = Collection::createFrom(elements: [$first]);

        /** @And another collection holding an equal element */
        $other = Collection::createFrom(elements: [$second]);

        /** @When comparing them in both directions */
        $actual = [$collection->equals(other: $other), $other->equals(other: $collection)];

        /** @Then they are equal */
        self::assertSame([true, true], $actual);
    }

    public function testEqualsWhenSameInstanceIsInfiniteThenItIsEqualWithoutBeingRead(): void
    {
        /** @Given a lazy collection without an end */
        $collection = Collection::createLazyFromClosure(factory: static function (): Generator {
            while (true) {
                yield 1;
            }
        });

        /** @When comparing it with itself */
        $actual = $collection->equals(other: $collection);

        /** @Then it is equal */
        self::assertTrue($actual);
    }

    public function testContainsWhenNestedCollectionIsAlreadyEvaluatedThenItIsStillFound(): void
    {
        /** @Given a collection */
        $nested = Collection::createFrom(elements: [1])->add(2);

        /** @And another collection that holds it */
        $collection = Collection::createFrom(elements: [$nested]);

        /** @And an equal collection already evaluated */
        $evaluated = Collection::createFrom(elements: [1, 2]);

        /** @And whose elements were counted */
        $evaluated->count();

        /** @When the evaluated collection is looked for */
        $actual = $collection->contains(element: $evaluated);

        /** @Then it is found */
        self::assertTrue($actual);
    }

    #[DataProvider('differentElementsDataProvider')]
    public function testEqualsWhenElementsAreDifferentThenCollectionsAreDifferentBothWays(
        mixed $first,
        mixed $second
    ): void {
        /** @Given a collection holding one element */
        $collection = Collection::createFrom(elements: [$first]);

        /** @And another collection holding a different element */
        $other = Collection::createFrom(elements: [$second]);

        /** @When comparing them in both directions */
        $actual = [$collection->equals(other: $other), $other->equals(other: $collection)];

        /** @Then they are different */
        self::assertSame([false, false], $actual);
    }

    public function testEqualsWhenOneCollectionIteratesInItsOwnWayThenBothDirectionsAgree(): void
    {
        /** @Given a collection */
        $collection = Collection::createFrom(elements: [1, 2]);

        /** @And another one with the same elements, which gives them to a loop from the last one */
        $other = Countdown::createFrom(elements: [1, 2]);

        /** @When comparing them in both directions */
        $actual = [$collection->equals(other: $other), $other->equals(other: $collection)];

        /** @Then both compare the elements they hold */
        self::assertSame([true, true], $actual);
    }

    public function testContainsWhenElementsAreScalarsThenTheyAreNotConvertedToFindAnObject(): void
    {
        /** @Given a collection of scalars */
        $collection = Collection::createFrom(elements: [1, 1.5, 'a']);

        /** @When looking for an object */
        $actual = $collection->contains(element: new PostalCode(value: 1));

        /** @Then it is not found */
        self::assertFalse($actual);
    }

    public function testContainsWhenNestedElementsAreReleasedThenTheNextOnesAreStillCompared(): void
    {
        /** @Given a lazy collection that creates each element only when it is read */
        $element = Collection::createLazyFrom(elements: ['a', 'a', 'a', 'b'])->map(
            transformations: static fn(string $value): PostalCode => new PostalCode(value: $value)
        );

        /** @And a collection that holds it */
        $collection = Collection::createFrom(elements: [$element]);

        /** @And a code that equals only the first ones */
        $code = new PostalCode(value: 'a');

        /** @When looking for a collection that repeats that code */
        $actual = $collection->contains(element: Collection::createFrom(elements: [$code, $code, $code, $code]));

        /** @Then the last element makes it different */
        self::assertFalse($actual);
    }

    public function testRemoveWhenIdentifiersLookLikeTheSameNumberThenOnlyTheGivenOneIsRemoved(): void
    {
        /** @Given a collection of identifiers that PHP reads as the number zero */
        $collection = Collection::createFrom(elements: [
            new PostalCode(value: '0e12'),
            new PostalCode(value: '0e99'),
            new PostalCode(value: 'A')
        ]);

        /** @When one of them is removed */
        $actual = $collection->remove(element: new PostalCode(value: '0e12'));

        /** @Then the others remain */
        self::assertSame(2, $actual->count());

        /** @And the one that looks like the same number is still there */
        self::assertSame('0e99', $actual->getBy(index: 0)->value);
    }

    public static function equalElementsDataProvider(): array
    {
        $queue = new SplQueue();
        $queue->enqueue(value: 'first');

        $sameQueue = new SplQueue();
        $sameQueue->enqueue(value: 'first');

        $loop = new Category(name: 'loop');
        $loop->parent = $loop;

        $first = new Category(name: 'loop');
        $second = new Category(name: 'loop');
        $first->parent = $second;
        $second->parent = $first;

        $parent = new Category(name: 'parent');
        $child = new Category(name: 'child');
        $child->parent = $parent;
        $parent->children = Collection::createFrom(elements: [$child]);

        $sameParent = new Category(name: 'parent');
        $sameChild = new Category(name: 'child');
        $sameChild->parent = $sameParent;
        $sameParent->children = Collection::createLazyFrom(elements: [$sameChild]);

        $broken = new Reading(celsius: NAN);
        $untyped = new PostalCode(value: NAN);

        $connection = new SplFileInfo(filename: '/tmp');
        $moment = new DateTimeImmutable('2026-01-01T00:00:00Z');
        $dragon = new Dragon(name: 'Smaug', description: 'fire');

        return [
            'Null'                                  => [null, null],
            'Same array'                            => [['a' => 1], ['a' => 1]],
            'Same enum case'                        => [Status::PAID, Status::PAID],
            'Zero and negative zero'                => [0.0, -0.0],
            'Same instance that holds no number'    => [$broken, $broken],
            'Same instance with a mixed property'   => [$untyped, $untyped],
            'Same native instance'                  => [$connection, $connection],
            'Own equals method'                     => [new Coupon(code: 'off10'), new Coupon(code: 'OFF10')],
            'Own equals and hash methods'           => [new Sku(code: 'a1'), new Sku(code: 'A1')],
            'Own equals with a static hash method'  => [new Badge(code: 'a1'), new Badge(code: 'A1')],
            'Plain objects'                         => [$dragon, clone $dragon],
            'Plain object with null'                => [new PostalCode(value: null), new PostalCode(value: null)],
            'Plain object with negative zero'       => [new PostalCode(value: 0.0), new PostalCode(value: -0.0)],
            'Plain object with own equals inside'   => [
                new PostalCode(value: new Coupon(code: 'off10')),
                new PostalCode(value: new Coupon(code: 'OFF10'))
            ],
            'Plain object with own equals in array' => [
                new PostalCode(value: ['coupon' => new Coupon(code: 'off10')]),
                new PostalCode(value: ['coupon' => new Coupon(code: 'OFF10')])
            ],
            'Plain object with a date inside'       => [
                new PostalCode(value: $moment),
                new PostalCode(value: new DateTimeImmutable('2025-12-31T21:00:00-03:00'))
            ],
            'Plain object with array in any order'  => [
                new PostalCode(value: ['a' => 1, 'b' => 2]),
                new PostalCode(value: ['b' => 2, 'a' => 1])
            ],
            'Equals method for another type'        => [new Locker(number: 1), new Locker(number: 1)],
            'Dynamic properties in any order'       => [(object)['a' => 1, 'b' => 2], (object)['b' => 2, 'a' => 1]],
            'Dates in different zones'              => [$moment, new DateTimeImmutable('2025-12-31T21:00:00-03:00')],
            'Dates of different classes'            => [$moment, new DateTime('2026-01-01T00:00:00Z')],
            'Date classes with own equality'        => [
                new Deadline('2026-01-01T00:00:00Z'),
                new Deadline('2026-01-01T00:00:00Z')
            ],
            'Date class with its own format'        => [$moment, new Holiday('2026-01-01T00:00:00Z')],
            'Date intervals'                        => [new DateInterval('P1D'), new DateInterval('P1D')],
            'Native containers'                     => [$queue, $sameQueue],
            'Native containers of values'           => [new ArrayObject(['a']), new ArrayObject(['a'])],
            'Native classes'                        => [
                new ReflectionClass(Dragon::class),
                new ReflectionClass(Dragon::class)
            ],
            'Native numbers of different scales'    => [new Number('1.0'), new Number('1.00')],
            'Same callable'                         => [strlen(...), strlen(...)],
            'Cycles of different lengths'           => [$loop, $first],
            'Cycles through collections'            => [$parent, $sameParent],
            'Eager and lazy collections'            => [
                Collection::createFrom(elements: [1, new Coupon(code: 'off10')]),
                Collection::createLazyFrom(elements: ['x' => 1, 'y' => new Coupon(code: 'OFF10')])
            ],
            'Collections with their own equality'   => [
                Labels::createFrom(elements: ['fragile']),
                Labels::createFrom(elements: ['FRAGILE'])
            ],
            'Value objects holding collections'     => [
                new Basket(contents: Collection::createFrom(elements: [new Sku(code: 'a1')])),
                new Basket(contents: Collection::createFromEmpty()->add(new Sku(code: 'A1')))
            ]
        ];
    }

    public static function differentElementsDataProvider(): array
    {
        $queue = new SplQueue();
        $queue->enqueue(value: 'first');

        $loop = new Category(name: 'loop');
        $loop->parent = $loop;

        $numeric = new Category(name: '1');
        $numeric->parent = $numeric;

        $padded = new Category(name: '01');
        $padded->parent = $padded;

        $incomplete = new Category(name: 'loop');
        $incomplete->parent = new Category(name: 'loop');

        $unfinished = new ReflectionClass(Deadline::class)->newInstanceWithoutConstructor();
        $moment = new DateTimeImmutable('2026-01-01T00:00:00Z');

        return [
            'Integer and text'                       => [1, '1'],
            'Integer and float'                      => [1, 1.0],
            'Arrays in another order'                => [['a' => 1, 'b' => 2], ['b' => 2, 'a' => 1]],
            'Arrays with different instances'        => [[new Coupon(code: 'a')], [new Coupon(code: 'a')]],
            'Scalar and object of scalars'           => [1, new Release(name: 'stable', number: 1)],
            'Object and scalar'                      => [new PostalCode(value: 1), 1],
            'Scalar and object with own equals'      => ['a1', new Sku(code: 'a1')],
            'Scalar and object that holds an array'  => ['a1', new PostalCode(value: ['a1'])],
            'Different enum cases'                   => [Status::PAID, Status::PENDING],
            'Leading zeros'                          => [new PostalCode(value: '00123'), new PostalCode(value: '123')],
            'Exponents'                              => [new PostalCode(value: '0e12'), new PostalCode(value: '0e99')],
            'Number and date in one property'        => [new Reference(value: $moment), new Reference(value: 1)],
            'Text and object with its own text'      => [
                new PostalCode(value: new SealedLabel()),
                new PostalCode(value: 'sealed')
            ],
            'Properties that hold no number'         => [new Reading(celsius: NAN), new Reading(celsius: NAN)],
            'Dynamic properties of other names'      => [(object)['a' => 1], (object)['b' => 1]],
            'Text and integer'                       => [new PostalCode(value: '123'), new PostalCode(value: 123)],
            'Null and false'                         => [new PostalCode(value: null), new PostalCode(value: false)],
            'Leading zeros inside an array'          => [
                new PostalCode(value: ['code' => '00123']),
                new PostalCode(value: ['code' => '123'])
            ],
            'Null and absent key'                    => [
                new PostalCode(value: ['a' => null, 'b' => 1]),
                new PostalCode(value: ['b' => 1, 'c' => 1])
            ],
            'Additional key'                         => [
                new PostalCode(value: ['a' => 1]),
                new PostalCode(value: ['a' => 1, 'b' => null])
            ],
            'Array and object inside'                => [
                new PostalCode(value: ['a' => 1]),
                new PostalCode(value: new Coupon(code: 'a'))
            ],
            'Nested rows with different instances'   => [
                Collection::createFrom(elements: [[new Coupon(code: 'a')]]),
                Collection::createFrom(elements: [[new Coupon(code: 'a')]])
            ],
            'Own equals method'                      => [new Coupon(code: 'off10'), new Coupon(code: 'off20')],
            'Own equals and hash methods'            => [new Sku(code: 'a1'), new Sku(code: 'a2')],
            'Different classes'                      => [new Sku(code: 'a1'), new Coupon(code: 'a1')],
            'Equals method for another type'         => [new Locker(number: 1), new Locker(number: 2)],
            'Different moments'                      => [$moment, new DateTimeImmutable('2026-01-01T00:00:00.000001Z')],
            'Date and date class with own equality'  => [$moment, new Deadline('2026-01-01T00:00:00Z')],
            'Incomplete date class and date'         => [$unfinished, $moment],
            'Dates of different classes and moments' => [$moment, new DateTime('2026-01-02T00:00:00Z')],
            'Enum cases with own equals method'      => [Shade::DARK, Shade::NIGHT],
            'Date and plain object'                  => [$moment, new stdClass()],
            'Plain object and date'                  => [new stdClass(), $moment],
            'Date intervals'                         => [new DateInterval('P1D'), new DateInterval('P2D')],
            'Native containers'                      => [$queue, new SplQueue()],
            'Native containers of values'            => [new ArrayObject(['1']), new ArrayObject(['01'])],
            'Native classes'                         => [
                new ReflectionClass(Dragon::class),
                new ReflectionClass(Coupon::class)
            ],
            'Native objects with hidden state'       => [
                new SplFileInfo(filename: '/tmp'),
                new SplFileInfo(filename: '/tmp')
            ],
            'Different callables'                    => [strlen(...), strtoupper(...)],
            'Different numbers'                      => [new Number('1.0'), new Number('2.0')],
            'Cycles that hold numeric text'          => [$numeric, $padded],
            'Cycle and chain'                        => [$loop, $incomplete],
            'Collections of different classes'       => [
                Carriers::createFrom(elements: ['DHL']),
                Collection::createFrom(elements: ['DHL'])
            ],
            'Collections in another order'           => [
                Collection::createFrom(elements: [1, 2]),
                Collection::createFrom(elements: [2, 1])
            ]
        ];
    }
}
