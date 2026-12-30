<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use Closure;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Collection\Models\Playlist;
use Test\TinyBlocks\Collection\Models\Priority;
use Test\TinyBlocks\Collection\Models\Release;
use Test\TinyBlocks\Collection\Models\Season;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Order;

final class CollectionSelectionTest extends TestCase
{
    public function testDistinctWhenSubclassThenTypeIsKept(): void
    {
        /** @Given a typed collection */
        $playlist = Playlist::createFrom(elements: ['intro', 'intro']);

        /** @When asking for its distinct elements */
        $actual = $playlist->distinct();

        /** @Then it is a collection of the same type */
        self::assertInstanceOf(Playlist::class, $actual);
    }

    #[DataProvider('collectionsDataProvider')]
    public function testExtremesWhenEmptyThenTheyAreTheDefault(Closure $createFrom): void
    {
        /** @Given a collection without elements */
        $collection = $createFrom([]);

        /** @When asking for the lowest and the highest, with and without a default */
        $actual = [
            $collection->lowest(),
            $collection->highest(),
            $collection->lowest(defaultValueIfNotFound: 'none'),
            $collection->highest(defaultValueIfNotFound: 'none')
        ];

        /** @Then they are the default */
        self::assertSame([null, null, 'none', 'none'], $actual);
    }

    #[DataProvider('collectionsDataProvider')]
    public function testExtremesWhenComparatorIsGivenThenItDecides(Closure $createFrom): void
    {
        /** @Given words where two have the shortest length, and two the longest */
        $collection = $createFrom(['pear', 'fig', 'yam', 'banana', 'cherry']);

        /** @And a comparison by the length */
        $comparator = static fn(string $first, string $second): int => (strlen($first) <=> strlen($second));

        /** @When asking for the lowest and the highest */
        $actual = [$collection->lowest(comparator: $comparator), $collection->highest(comparator: $comparator)];

        /** @Then they are the first ones of each length */
        self::assertSame(['fig', 'banana'], $actual);
    }

    #[DataProvider('repeatedElementsDataProvider')]
    public function testDistinctThenFirstOccurrencesStayUnderTheirKeys(array $elements, array $expected): void
    {
        /** @Given elements of which some may repeat */
        $eager = Collection::createFrom(elements: $elements);
        $lazy = Collection::createLazyFrom(elements: $elements);

        /** @When asking for the distinct ones */
        $actual = [$eager->distinct()->elements(), $lazy->distinct()->elements()];

        /** @Then only the first occurrence of each one remains */
        self::assertSame(
            [$expected, $expected],
            array_map(static fn(array $distinct): array => array_keys($distinct), $actual)
        );
    }

    #[DataProvider('collectionsDataProvider')]
    public function testKeyByWhenKeysAreUniqueThenElementsAreUnderThem(Closure $createFrom): void
    {
        /** @Given two releases */
        $beta = new Release(name: 'beta', number: 1);
        $stable = new Release(name: 'stable', number: 2);

        /** @When keying them by the name */
        $actual = $createFrom([$beta, $stable])->keyBy(
            classifier: static fn(Release $release): string => $release->name
        );

        /** @Then each one is under its name */
        self::assertSame(['beta' => $beta, 'stable' => $stable], $actual->elements());
    }

    #[DataProvider('comparableElementsDataProvider')]
    public function testExtremesWhenNoComparatorThenTheyAreTheFirstOfEachOrder(array $elements): void
    {
        /** @Given elements that can be compared */
        $collection = Collection::createFrom(elements: $elements);

        /** @When asking for the lowest and the highest */
        $actual = [$collection->lowest(), $collection->highest()];

        /** @Then they are the ones that come first when sorting */
        self::assertSame(
            [
                $collection->sort(order: Order::ASCENDING_VALUE)->first(),
                $collection->sort(order: Order::DESCENDING_VALUE)->first()
            ],
            $actual
        );
    }

    public function testDistinctWhenLazyThenReadStopsWithTheElementsThatAreNeeded(): void
    {
        /** @Given a source that never ends */
        $collection = Collection::createLazyFromClosure(factory: static function (): Generator {
            for ($number = 0; true; $number++) {
                yield intdiv($number, 2);
            }
        });

        /** @When only three distinct numbers are needed */
        $actual = $collection->distinct()->slice(offset: 0, length: 3)->elements();

        /** @Then they are given, and the source was not read to the end */
        self::assertSame([0 => 0, 2 => 1, 4 => 2], $actual);
    }

    #[DataProvider('collectionsDataProvider')]
    public function testKeyByWhenKeyRepeatsThenLastElementStaysInTheFirstPosition(Closure $createFrom): void
    {
        /** @Given words, two of which start with the same letter */
        $collection = $createFrom(['pear', 'fig', 'plum']);

        /** @When keying them by the letter */
        $actual = $collection->keyBy(classifier: static fn(string $word): string => $word[0]);

        /** @Then the last of the two replaces the first */
        self::assertSame(['p' => 'plum', 'f' => 'fig'], $actual->elements());

        /** @And they count as one */
        self::assertSame(2, $actual->count());
    }

    public function testKeyByWhenClassifierReturnsAnEnumThenKeyIsItsValueOrItsName(): void
    {
        /** @Given a case with a value and one without */
        $collection = Collection::createFrom(elements: [Priority::LOW, Season::WINTER]);

        /** @When keying them by themselves */
        $actual = $collection->keyBy(classifier: static fn(Priority|Season $case): Priority|Season => $case);

        /** @Then the keys are the value of one and the name of the other */
        self::assertSame(['postponed', 'WINTER'], array_keys($actual->elements()));
    }

    public static function collectionsDataProvider(): array
    {
        return [
            'Lazy'  => [Collection::createLazyFrom(...)],
            'Eager' => [Collection::createFrom(...)]
        ];
    }

    public static function repeatedElementsDataProvider(): array
    {
        $closure = static fn(): int => 1;

        return [
            'None'                         => [[], []],
            'Texts'                        => [['a' => 'x', 'b' => 'y', 'c' => 'x'], ['a', 'b']],
            'Values of different types'    => [[1, '1', 1.0, true, null, false, 0, ''], [0, 1, 2, 3, 4, 5, 6, 7]],
            'Values repeated'              => [[1, 1, null, null, 1.5, 1.5, true, true], [0, 2, 4, 6]],
            'Zeros of both signs'          => [[0.0, -0.0], [0]],
            'Not a number'                 => [[NAN, NAN], [0, 1]],
            'Arrays'                       => [[[1, 2], [1, 2], [2, 1], [0.0], [-0.0]], [0, 2, 3]],
            'Arrays that hold a closure'   => [[[$closure], [$closure]], [0]],
            'Cases of an enum'             => [[Priority::LOW, Priority::HIGH, Priority::LOW], [0, 1]],
            'Dates of the same moment'     => [
                [
                    new DateTimeImmutable('2026-01-01T00:00:00Z'),
                    new DateTimeImmutable('2026-01-01T01:00:00+01:00'),
                    new DateTimeImmutable('2026-01-02T00:00:00Z')
                ],
                [0, 2]
            ],
            'Objects with the same values' => [
                [
                    new Release(name: 'stable', number: 1),
                    new Release(name: 'stable', number: 1),
                    new Release(name: 'stable', number: 2)
                ],
                [0, 2]
            ]
        ];
    }

    public static function comparableElementsDataProvider(): array
    {
        return [
            'Numbers'                => [[3, 1, 2]],
            'Only null'              => [[null]],
            'Texts'                  => [['pear', 'fig', 'plum']],
            'Null among numbers'     => [[2, null, 1]],
            'Dates'                  => [
                [
                    new DateTimeImmutable('2026-01-02T00:00:00Z'),
                    new DateTimeImmutable('2026-01-01T00:00:00Z'),
                    new DateTimeImmutable('2026-01-03T00:00:00Z')
                ]
            ],
            'Arrays'                 => [[[2, 1], [1, 2], [3, 0]]],
            'Cases of a backed enum' => [[Priority::NORMAL, Priority::LOW, Priority::HIGH]],
            'Objects with compareTo' => [
                [
                    new Release(name: 'stable', number: 2),
                    new Release(name: 'zeta', number: 1),
                    new Release(name: 'alpha', number: 3),
                    new Release(name: 'other', number: 3),
                    new Release(name: 'first', number: 1)
                ]
            ]
        ];
    }
}
