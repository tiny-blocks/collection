<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection;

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
}
