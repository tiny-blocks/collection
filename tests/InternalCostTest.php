<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection;

use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Test\TinyBlocks\Collection\Models\Dragon;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Transforming\Add;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\NaturalOrder;
use TinyBlocks\Collection\Internal\Stages;

final class InternalCostTest extends TestCase
{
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

    public function testNaturalOrderWhenValuesAreScalarThenNativeSortIsPossible(): void
    {
        /** @Given integers, a text, and an absent value */
        $values = [2, 'a', 1, null];

        /** @When asking whether the native sort orders them as the spaceship operator does */
        $actual = NaturalOrder::isTotalFor(values: $values);

        /** @Then the faster native sort is used */
        self::assertTrue($actual);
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
}
