<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection;

use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Test\TinyBlocks\Collection\Models\Dragon;
use Test\TinyBlocks\Collection\Models\Reading;
use Test\TinyBlocks\Collection\Models\Release;
use TinyBlocks\Collection\Internal\Comparing\ObjectType;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;
use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Collecting;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Transforming\Add;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\NaturalOrder;
use TinyBlocks\Collection\Internal\Stages;

final class InternalCostTest extends TestCase
{
    public function testStagesWhenNoOtherFollowsThenResultIsNotStreamed(): void
    {
        /** @Given an operation that tells which of its forms was used */
        $operation = new
        /** @implements Collecting<int|string, mixed> */
        class implements Collecting {
            public function apply(iterable $elements): Generator
            {
                yield 'streamed';
            }

            public function collect(iterable $elements): array
            {
                return ['collected'];
            }
        };

        /** @When it is the only stage */
        $actual = Stages::of(operations: [$operation])->materializeFrom(source: [1]);

        /** @Then the faster form is used */
        self::assertSame(['collected'], $actual);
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

            public function applyToAll(array $elements): array
            {
                return ['at once'];
            }
        };

        /** @When the stage runs over an array */
        $actual = Stages::of(operations: [$operation])->materializeFrom(source: [1]);

        /** @Then the faster form is used */
        self::assertSame(['at once'], $actual);
    }

    public function testStagesWhenSameOperationIsRepeatedThenOneStageIsHeld(): void
    {
        /** @Given the stages of a collection that received an element */
        $stages = Stages::of(operations: [Add::these(newElements: [1])]);

        /** @When another element is added */
        $actual = $stages->followedBy(operation: Add::these(newElements: [2]));

        /** @Then there is still a single stage, so its number does not grow in a loop */
        self::assertEquals(
            [Add::these(newElements: [1])->extendedWith(operands: Operands::from(values: [2]))],
            $actual->operations
        );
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

    public function testOperandsWhenExtendedOneByOneThenChunksGrowWithTheLogarithm(): void
    {
        /** @Given the operands of an operation */
        $operands = Operands::from(values: [1]);

        /** @When extending them one by one up to seven */
        $actual = array_reduce(
            range(2, 7),
            static fn(Operands $extended, int $value): Operands => $extended->followedBy(
                operands: Operands::from(values: [$value])
            ),
            $operands
        );

        /** @Then they are held in chunks of four, two, and one, so extending them copies few of them */
        self::assertSame(
            [[1, 2, 3, 4], [5, 6], [7]],
            new ReflectionProperty(Operands::class, 'chunks')->getValue($actual)
        );
    }

    public function testObjectTypesWhenClassIsAlreadyKnownThenItIsNotInspectedAgain(): void
    {
        /** @Given the type of an object */
        $type = ObjectTypes::of(subject: new Dragon(name: 'Smaug', description: 'gold'));

        /** @When asking for the type of another object of the same class */
        $actual = ObjectTypes::of(subject: new Dragon(name: 'Norbert', description: 'green'));

        /** @Then it is the one already known */
        self::assertSame($type, $actual);
    }

    public function testScalarPropertiesWhenTypeIsAlreadyKnownThenItIsNotInspectedAgain(): void
    {
        /** @Given the type of an object */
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

    public function testScalarPropertiesWhenNumberSitsInNullableOneThenLooseComparisonIsPossible(): void
    {
        /** @Given a type whose property holds a number or nothing */
        $type = ObjectType::from(subject: new Reading(celsius: null));

        /** @When asking whether a number in it is safe to compare loosely */
        $actual = $type->scalarProperties()->hold(state: ['celsius' => 1.5]);

        /** @Then the faster native comparison is used */
        self::assertTrue($actual);
    }
}
