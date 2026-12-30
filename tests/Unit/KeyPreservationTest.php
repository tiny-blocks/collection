<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Collection\KeyPreservation;

final class KeyPreservationTest extends TestCase
{
    #[DataProvider('keyPreservationProvider')]
    public function testDiscardsKeysWhenCaseGivenThenOnlyDiscardDoes(
        bool $expected,
        KeyPreservation $keyPreservation
    ): void {
        /** @Given a choice about the keys */

        /** @When asking whether the keys are discarded */
        $actual = $keyPreservation->discardsKeys();

        /** @Then only the discard choice answers yes */
        self::assertSame($expected, $actual);
    }

    public static function keyPreservationProvider(): array
    {
        return [
            'Discard'  => ['keyPreservation' => KeyPreservation::DISCARD, 'expected' => true],
            'Preserve' => ['keyPreservation' => KeyPreservation::PRESERVE, 'expected' => false]
        ];
    }
}
