<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Order;

final class CollectionSerializationTest extends TestCase
{
    public function testSerializeWhenStagesArePendingThenTheyRunAfterwards(): void
    {
        /** @Given a collection that was extended and sorted, but not read yet */
        $collection = Collection::createFrom(elements: [3, 1])->add(2)->sort(order: Order::DESCENDING_VALUE);

        /** @When it is serialized and read back */
        $actual = unserialize(serialize($collection));

        /** @Then the elements are the ones of the original */
        self::assertSame([0 => 3, 2 => 2, 1 => 1], $actual->elements());
    }

    public function testSerializeWhenOperationsHoldClosuresThenResultIsKept(): void
    {
        /** @Given an eager collection with a pending closure */
        $collection = Collection::createFrom(elements: ['a' => 1, 'b' => 2])
            ->map(transformations: static fn(mixed $value): array => [$value]);

        /** @When it is serialized and read back */
        $actual = unserialize(serialize($collection));

        /** @Then the elements are the transformed ones */
        self::assertSame(['a' => [1], 'b' => [2]], $actual->elements());
    }

    public function testSerializeWhenLazyAndPendingThenOperationsRunAfterwards(): void
    {
        /** @Given a lazy collection with operations that were not run yet */
        $collection = Collection::createLazyFrom(elements: ['a' => 3, 'b' => 1])->add(2)->remove(element: 1);

        /** @When it is serialized and read back */
        $actual = unserialize(serialize($collection));

        /** @Then the elements are the ones of the original */
        self::assertSame([0 => 3, 2 => 2], $actual->elements());
    }

    #[DataProvider('pendingOperationsOfEarlierVersionsDataProvider')]
    public function testUnserializeWhenEarlierVersionLeftAnOperationPendingThenItRuns(
        string $payload,
        array $expected
    ): void {
        /** @Given a collection that version 2.7.2 serialized unread, with a bar in the place of the null bytes */
        $serialized = strtr($payload, '|', "\0");

        /** @When it is read back */
        $actual = unserialize($serialized);

        /** @Then the operation runs on the elements it had */
        self::assertSame($expected, $actual->elements());
    }

    #[DataProvider('payloadsOfEarlierVersionsDataProvider')]
    public function testUnserializeWhenPayloadIsFromAnEarlierVersionThenElementsRemain(string $payload): void
    {
        /** @Given a collection serialized by version 2.6.3, with a bar in the place of the null bytes */
        $serialized = strtr($payload, '|', "\0");

        /** @When it is read back */
        $actual = unserialize($serialized);

        /** @Then the elements are the ones it had */
        self::assertSame(['a' => 'DHL'], $actual->elements());
    }

    public static function payloadsOfEarlierVersionsDataProvider(): array
    {
        return [
            'Lazy'                => [
                implode('', [
                    'O:32:"TinyBlocks\Collection\Collection":1:{',
                    's:42:"|TinyBlocks\Collection\Collection|pipeline";',
                    'O:43:"TinyBlocks\Collection\Internal\LazyPipeline":2:{',
                    's:51:"|TinyBlocks\Collection\Internal\LazyPipeline|source";a:1:{s:1:"a";s:3:"DHL";',
                    '}s:51:"|TinyBlocks\Collection\Internal\LazyPipeline|stages";a:0:{}}}'
                ])
            ],
            'Eager'               => [
                implode('', [
                    'O:32:"TinyBlocks\Collection\Collection":1:{',
                    's:42:"|TinyBlocks\Collection\Collection|pipeline";',
                    'O:44:"TinyBlocks\Collection\Internal\EagerPipeline":1:{',
                    's:61:"|TinyBlocks\Collection\Internal\EagerPipeline|materialization";',
                    'O:46:"TinyBlocks\Collection\Internal\Materialization":3:{',
                    's:53:"|TinyBlocks\Collection\Internal\Materialization|cache";N;',
                    's:54:"|TinyBlocks\Collection\Internal\Materialization|source";a:1:{s:1:"a";s:3:"DHL";',
                    '}s:54:"|TinyBlocks\Collection\Internal\Materialization|stages";a:0:{}}}}'
                ])
            ],
            'Eager and evaluated' => [
                implode('', [
                    'O:32:"TinyBlocks\Collection\Collection":1:{',
                    's:42:"|TinyBlocks\Collection\Collection|pipeline";',
                    'O:44:"TinyBlocks\Collection\Internal\EagerPipeline":1:{',
                    's:61:"|TinyBlocks\Collection\Internal\EagerPipeline|materialization";',
                    'O:46:"TinyBlocks\Collection\Internal\Materialization":3:{',
                    's:53:"|TinyBlocks\Collection\Internal\Materialization|cache";a:1:{s:1:"a";s:3:"DHL";',
                    '}s:54:"|TinyBlocks\Collection\Internal\Materialization|source";a:1:{s:1:"a";s:3:"DHL";',
                    '}s:54:"|TinyBlocks\Collection\Internal\Materialization|stages";a:0:{}}}}'
                ])
            ]
        ];
    }

    public static function pendingOperationsOfEarlierVersionsDataProvider(): array
    {
        $lazy = implode('', [
            'O:32:"TinyBlocks\Collection\Collection":1:{',
            's:42:"|TinyBlocks\Collection\Collection|pipeline";',
            'O:43:"TinyBlocks\Collection\Internal\LazyPipeline":2:{',
            's:51:"|TinyBlocks\Collection\Internal\LazyPipeline|source";a:2:{s:1:"a";s:3:"DHL";s:1:"b";s:3:"UPS";}',
            's:51:"|TinyBlocks\Collection\Internal\LazyPipeline|stages";a:1:{i:0;%s}}}'
        ]);
        $eager = implode('', [
            'O:32:"TinyBlocks\Collection\Collection":1:{',
            's:42:"|TinyBlocks\Collection\Collection|pipeline";',
            'O:44:"TinyBlocks\Collection\Internal\EagerPipeline":1:{',
            's:61:"|TinyBlocks\Collection\Internal\EagerPipeline|materialization";',
            'O:46:"TinyBlocks\Collection\Internal\Materialization":3:{',
            's:53:"|TinyBlocks\Collection\Internal\Materialization|cache";N;',
            's:54:"|TinyBlocks\Collection\Internal\Materialization|source";a:2:{s:1:"a";s:3:"DHL";s:1:"b";s:3:"UPS";}',
            's:54:"|TinyBlocks\Collection\Internal\Materialization|stages";a:1:{i:0;%s}}}}'
        ]);
        $add = implode('', [
            'O:58:"TinyBlocks\Collection\Internal\Operations\Transforming\Add":1:{',
            's:71:"|TinyBlocks\Collection\Internal\Operations\Transforming\Add|newElements";',
            'O:50:"TinyBlocks\Collection\Internal\Operations\Operands":1:{',
            's:58:"|TinyBlocks\Collection\Internal\Operations\Operands|chunks";a:1:{i:0;a:1:{i:0;s:3:"UPS";}}}',
            '}'
        ]);
        $merge = implode('', [
            'O:60:"TinyBlocks\Collection\Internal\Operations\Transforming\Merge":1:{',
            's:68:"|TinyBlocks\Collection\Internal\Operations\Transforming\Merge|others";',
            'O:50:"TinyBlocks\Collection\Internal\Operations\Operands":1:{',
            's:58:"|TinyBlocks\Collection\Internal\Operations\Operands|chunks";a:1:{i:0;a:1:{i:0;',
            'O:32:"TinyBlocks\Collection\Collection":1:{',
            's:42:"|TinyBlocks\Collection\Collection|pipeline";',
            'O:43:"TinyBlocks\Collection\Internal\LazyPipeline":2:{',
            's:51:"|TinyBlocks\Collection\Internal\LazyPipeline|source";a:1:{s:1:"z";s:3:"UPS";}',
            's:51:"|TinyBlocks\Collection\Internal\LazyPipeline|stages";a:0:{}}}',
            '}}}}'
        ]);
        $sort = implode('', [
            'O:64:"TinyBlocks\Collection\Internal\Operations\Transforming\Rearrange":2:{',
            's:71:"|TinyBlocks\Collection\Internal\Operations\Transforming\Rearrange|order";',
            'E:44:"TinyBlocks\Collection\Order:DESCENDING_VALUE";',
            's:73:"|TinyBlocks\Collection\Internal\Operations\Transforming\Rearrange|ranking";',
            'O:77:"TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\NaturalRanking":0:{}}'
        ]);
        $slice = implode('', [
            'O:62:"TinyBlocks\Collection\Internal\Operations\Transforming\Segment":2:{',
            's:70:"|TinyBlocks\Collection\Internal\Operations\Transforming\Segment|length";i:1;',
            's:70:"|TinyBlocks\Collection\Internal\Operations\Transforming\Segment|offset";i:1;}'
        ]);
        $remove = implode('', [
            'O:61:"TinyBlocks\Collection\Internal\Operations\Transforming\Remove":1:{',
            's:71:"|TinyBlocks\Collection\Internal\Operations\Transforming\Remove|unwanted";',
            'O:50:"TinyBlocks\Collection\Internal\Operations\Operands":1:{',
            's:58:"|TinyBlocks\Collection\Internal\Operations\Operands|chunks";a:1:{i:0;a:1:{i:0;s:3:"UPS";}}}',
            '}'
        ]);
        $flatten = 'O:62:"TinyBlocks\Collection\Internal\Operations\Transforming\FlatMap":0:{}';
        $removeAll = implode('', [
            'O:64:"TinyBlocks\Collection\Internal\Operations\Transforming\RemoveAll":1:{',
            's:75:"|TinyBlocks\Collection\Internal\Operations\Transforming\RemoveAll|predicate";N;}'
        ]);

        return [
            'Lazy and pending add'        => [sprintf($lazy, $add), ['DHL', 'UPS', 'UPS']],
            'Lazy and pending merge'      => [sprintf($lazy, $merge), ['DHL', 'UPS', 'UPS']],
            'Lazy and pending sort'       => [sprintf($lazy, $sort), ['b' => 'UPS', 'a' => 'DHL']],
            'Lazy and pending slice'      => [sprintf($lazy, $slice), ['b' => 'UPS']],
            'Lazy and pending remove'     => [sprintf($lazy, $remove), ['a' => 'DHL']],
            'Lazy and pending flatten'    => [sprintf($lazy, $flatten), ['DHL', 'UPS']],
            'Lazy and pending removeAll'  => [sprintf($lazy, $removeAll), []],
            'Eager and pending add'       => [sprintf($eager, $add), ['DHL', 'UPS', 'UPS']],
            'Eager and pending merge'     => [sprintf($eager, $merge), ['DHL', 'UPS', 'UPS']],
            'Eager and pending sort'      => [sprintf($eager, $sort), ['b' => 'UPS', 'a' => 'DHL']],
            'Eager and pending slice'     => [sprintf($eager, $slice), ['b' => 'UPS']],
            'Eager and pending remove'    => [sprintf($eager, $remove), ['a' => 'DHL']],
            'Eager and pending flatten'   => [sprintf($eager, $flatten), ['DHL', 'UPS']],
            'Eager and pending removeAll' => [sprintf($eager, $removeAll), []]
        ];
    }
}
