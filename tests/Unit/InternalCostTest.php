<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Test\TinyBlocks\Collection\Models\Dragon;
use Test\TinyBlocks\Collection\Models\Reading;
use Test\TinyBlocks\Collection\Models\Release;
use Test\TinyBlocks\Collection\Models\Stamp;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Internal\Comparing\ObjectType;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;
use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Transforming\Add;
use TinyBlocks\Collection\Internal\Operations\Transforming\DiscardKeys;
use TinyBlocks\Collection\Internal\Operations\Transforming\ElementwisePass;
use TinyBlocks\Collection\Internal\Operations\Transforming\Filter;
use TinyBlocks\Collection\Internal\Operations\Transforming\Map;
use TinyBlocks\Collection\Internal\Operations\Transforming\Predicates;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\ComparatorRanking;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\EnumRanking;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\NativeRanking;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\NaturalOrder;
use TinyBlocks\Collection\Internal\Operations\Transforming\Refined;
use TinyBlocks\Collection\Internal\Operations\Transforming\Transformations;
use TinyBlocks\Collection\Internal\Serialization;
use TinyBlocks\Collection\Internal\Stages;
use TinyBlocks\Collection\KeyPreservation;

final class InternalCostTest extends TestCase
{
    public function testStagesWhenOneRunsAloneThenItIsNotFused(): void
    {
        /** @Given an operation that cannot be with the one that comes next */
        $filter = new Filter(predicates: []);
        $discard = new DiscardKeys();

        /** @When the other one follows it */
        $actual = Stages::followedBy(stages: [$filter], operation: $discard);

        /** @Then each one is kept as it is */
        self::assertSame([$filter, $discard], $actual);
    }

    #[DataProvider('rankingsOfNaturalOrders')]
    public function testNaturalOrderThenItsFastestRankingIsUsed(string $expected, NaturalOrder $naturalOrder): void
    {
        /** @Given a natural order */
        /** @When asking for its ranking */
        $actual = $naturalOrder->ranking();

        /** @Then it is the one that costs the least for that order */
        self::assertSame($expected, $actual::class);
    }

    #[DataProvider('elementsToEncode')]
    public function testSerializationThenTellsWhetherNoMapperIsNeeded(bool $expected, array|Generator $elements): void
    {
        /** @Given the serialization of a collection with those elements */
        $serialization = Serialization::of(
            elements: $elements,
            collection: Collection::createFromEmpty(),
            keyPreservation: KeyPreservation::PRESERVE
        );

        /** @When asking whether the native encoding is enough */
        $actual = $serialization->isPlain();

        /** @Then only elements in memory that are scalar or null do without the mapper */
        self::assertSame($expected, $actual);
    }

    public function testPredicatesWhenThereIsOneThenItIsCalledDirectly(): void
    {
        /** @Given a predicate */
        $predicate = static fn(int $value): bool => $value > 1;

        /** @When merging it alone */
        $actual = new Predicates(predicates: [$predicate])->merged();

        /** @Then it is the same closure, without a loop around it */
        self::assertSame($predicate, $actual);
    }

    public function testStagesWhenAnOperationRepeatsThenASingleOneIsHeld(): void
    {
        /** @Given an operation after another */
        $stages = [new DiscardKeys(), Add::these(newElements: [1])];

        /** @When it is repeated */
        $actual = Stages::followedBy(stages: $stages, operation: Add::these(newElements: [2]));

        /** @Then their number does not grow, so a loop does not copy more each time */
        self::assertCount(2, $actual);

        /** @And the last one has the elements of both */
        self::assertSame([1, 2], $actual[1]->collect(elements: []));
    }

    public function testDistinctWhenHashesDifferThenElementsAreNotCompared(): void
    {
        /** @Given two elements with different hashes */
        $first = new Stamp(code: 'a');
        $second = new Stamp(code: 'b');

        /** @And a collection with them */
        $collection = Collection::createFrom(elements: [$first, $second]);

        /** @When asking for the distinct ones */
        $actual = $collection->distinct();

        /** @Then both remain */
        self::assertSame(2, $actual->count());

        /** @And they were never compared, so the time does not grow with the square of the size */
        self::assertSame([0, 0], [$first->comparisons, $second->comparisons]);
    }

    public function testTransformationsWhenThereIsOneThenItIsCalledDirectly(): void
    {
        /** @Given a transformation */
        $transformation = static fn(int $value): int => ($value * 2);

        /** @When merging it alone */
        $actual = new Transformations(transformations: [$transformation])->merged();

        /** @Then it is the same closure, without a loop around it */
        self::assertSame($transformation, $actual);
    }

    public function testStagesWhenElementsAreInMemoryThenTheyAreNotStreamed(): void
    {
        /** @Given an operation that tells which of its forms was used */
        $operation = new
        /** @implements Bulk<int|string, mixed> */
        class implements Bulk {
            public function apply(iterable $elements): Generator
            {
                yield 'streamed';
            }

            public function collect(iterable $elements): array
            {
                return ['at once'];
            }
        };

        /** @When another stage follows it over an array */
        $actual = Stages::collect(source: [1], stages: [$operation, new DiscardKeys()]);

        /** @Then the faster form is used */
        self::assertSame(['at once'], $actual);
    }

    public function testNaturalOrderWhenValuesAreDatesThenNativeSortIsPossible(): void
    {
        /** @Given a date and an absent one */
        $values = [new DateTimeImmutable('2026-01-01T00:00:00Z'), null];

        /** @When asking how they are ordered */
        $actual = NaturalOrder::of(values: $values);

        /** @Then the faster native sort is used */
        self::assertSame(NaturalOrder::NATIVE, $actual);
    }

    public function testNaturalOrderWhenValuesAreScalarThenNativeSortIsPossible(): void
    {
        /** @Given integers, a text, and an absent value */
        $values = [2, 'a', 1, null];

        /** @When asking whether the native sort orders them as the spaceship operator does */
        $actual = NaturalOrder::of(values: $values);

        /** @Then the faster native sort is used */
        self::assertSame(NaturalOrder::NATIVE, $actual);
    }

    #[DataProvider('operandsToCompare')]
    public function testOperandsThenTellWhetherOneNeedsMoreThanTheNativeComparison(bool $expected, array $values): void
    {
        /** @Given operands */
        $operands = Operands::from(values: $values);

        /** @When asking whether there is an object among them */
        $actual = $operands->haveObjects();

        /** @Then it tells it */
        self::assertSame($expected, $actual);
    }

    public function testOperandsWhenExtendedOneByOneThenChunksGrowWithTheLogarithm(): void
    {
        /** @Given the operands of an operation */
        $operands = Operands::from(values: [1]);

        /** @When extending them one by one up to seven */
        $actual = array_reduce(
            range(2, 7),
            static fn(Operands $extended, int $value): Operands => $extended->followedBy(
                Operands::from(values: [$value])
            ),
            $operands
        );

        /** @Then they are held in chunks of four, two, and one, so extending them copies few of them */
        self::assertSame(
            [[1, 2, 3, 4], [5, 6], [7]],
            new ReflectionProperty(Operands::class, 'chunks')->getValue($actual)
        );
    }

    public function testStagesWhenATransformationFollowsAPredicateThenTheyStayApart(): void
    {
        /** @Given a predicate and a transformation */
        $filter = new Filter(predicates: []);
        $map = new Map(transformations: [static fn(int $value): int => $value]);

        /** @When the transformation follows a pass that ends with the predicate */
        $actual = Stages::followedBy(
            stages: Stages::followedBy(stages: [$map], operation: $filter),
            operation: $map
        );

        /** @Then the pass stays direct, and the transformation starts another one */
        self::assertSame([ElementwisePass::class, Map::class], array_map(get_class(...), $actual));
    }

    public function testObjectTypesWhenClassIsAlreadyKnownThenItIsNotInspectedAgain(): void
    {
        /** @Given the type of the object */
        $type = ObjectTypes::of(subject: new Dragon(name: 'Smaug', description: 'gold'));

        /** @When asking for the type of another object of the same class */
        $actual = ObjectTypes::of(subject: new Dragon(name: 'Norbert', description: 'green'));

        /** @Then it is the one already known */
        self::assertSame($type, $actual);
    }

    public function testScalarPropertiesWhenTypeIsAlreadyKnownThenItIsNotInspectedAgain(): void
    {
        /** @Given the type of the object */
        $type = ObjectTypes::of(subject: new Release(name: 'stable', number: 1));

        /** @And its properties */
        $properties = $type->scalarProperties();

        /** @When asking for them again */
        $actual = $type->scalarProperties();

        /** @Then they are the ones already known */
        self::assertSame($properties, $actual);
    }

    public function testScalarPropertiesWhenNumberSitsInOneThenLooseComparisonIsPossible(): void
    {
        /** @Given a type whose first property holds only integers */
        $type = ObjectType::from(subject: new Release(name: 'stable', number: 1));

        /** @When asking whether a number, a text, a truth value, and an absent one are safe to compare loosely */
        $actual = $type->scalarProperties()->hold(state: ['number' => 1, 'name' => 'a', 'any' => true, 'none' => null]);

        /** @Then the faster native comparison is used */
        self::assertTrue($actual);
    }

    #[DataProvider('passesToMerge')]
    public function testStagesWhenElementwiseOperationsShareAPassThenTheDirectFormIsUsed(
        string $expected,
        Filter|Map $first,
        Filter|Map $second
    ): void {
        /** @Given an operation */
        /** @When another one follows it */
        $actual = array_map(
            static fn(ElementwisePass $pass): string => $pass->merged()::class,
            Stages::followedBy(stages: [$first], operation: $second)
        );

        /** @Then both share a pass, in the form that costs the least for their kinds */
        self::assertSame([$expected], $actual);
    }

    public function testScalarPropertiesWhenNumberSitsInNullableOneThenLooseComparisonIsPossible(): void
    {
        /** @Given a type whose property holds a number or nothing */
        $type = ObjectType::from(subject: new Reading(celsius: null));

        /** @When asking whether a number in it is safe to compare loosely */
        $actual = $type->scalarProperties()->hold(state: ['celsius' => 1.5]);

        /** @Then the faster native comparison is used */
        self::assertTrue($actual);
    }

    public static function elementsToEncode(): array
    {
        return [
            'Empty'                   => [true, []],
            'Streamed'                => [false, (static fn(): Generator => yield 1)()],
            'Scalars and null'        => [true, [1, 'a', 1.5, false, null]],
            'Array after a scalar'    => [false, [1, [2]]],
            'Object after a scalar'   => [false, [1, new Release(name: 'stable', number: 1)]],
            'Scalar after an object'  => [false, [new Release(name: 'stable', number: 1), 1]]
        ];
    }

    public static function passesToMerge(): array
    {
        $map = new Map(transformations: [static fn(int $value): int => $value]);
        $filter = new Filter(predicates: []);

        return [
            'Two predicates'               => ['expected' => Filter::class, 'first' => $filter, 'second' => $filter],
            'Two transformations'          => ['expected' => Map::class, 'first' => $map, 'second' => $map],
            'Transformation and predicate' => ['expected' => Refined::class, 'first' => $map, 'second' => $filter]
        ];
    }

    public static function operandsToCompare(): array
    {
        return [
            'No objects' => [false, [1, 'a', null, [1]]],
            'One object' => [true, [1, new Release(name: 'stable', number: 1), 2]]
        ];
    }

    public static function rankingsOfNaturalOrders(): array
    {
        return [
            'Native'     => ['expected' => NativeRanking::class, 'naturalOrder' => NaturalOrder::NATIVE],
            'Spaceship'  => ['expected' => ComparatorRanking::class, 'naturalOrder' => NaturalOrder::SPACESHIP],
            'Enum value' => ['expected' => EnumRanking::class, 'naturalOrder' => NaturalOrder::ENUM_VALUE],
            'Compare to' => ['expected' => ComparatorRanking::class, 'naturalOrder' => NaturalOrder::COMPARE_TO]
        ];
    }
}
