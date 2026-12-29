<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\ComparatorRanking;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\NaturalRanking;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\Ranking;
use TinyBlocks\Collection\Order;

use function is_array;
use function is_null;

final readonly class Rearrange implements Bulk
{
    private function __construct(private Order $order, private Ranking $ranking)
    {
    }

    public static function by(Order $order, ?Closure $comparator): Rearrange
    {
        return new Rearrange(
            order: $order,
            ranking: is_null($comparator) ? new NaturalRanking() : new ComparatorRanking(comparator: $comparator)
        );
    }

    public function apply(iterable $elements): Generator
    {
        $keys = [];
        $values = [];

        foreach ($elements as $key => $value) {
            $keys[] = $key;
            $values[] = $value;
        }

        $positions = match ($this->order) {
            Order::ASCENDING_KEY    => new NaturalRanking()->ascending(values: $keys),
            Order::DESCENDING_KEY   => new NaturalRanking()->descending(values: $keys),
            Order::ASCENDING_VALUE  => $this->ranking->ascending(values: $values),
            Order::DESCENDING_VALUE => $this->ranking->descending(values: $values)
        };

        foreach (array_keys($positions) as $position) {
            yield $keys[$position] => $values[$position];
        }
    }

    public function collect(iterable $elements): array
    {
        $arranged = is_array($elements) ? $elements : iterator_to_array($elements);

        match ($this->order) {
            Order::ASCENDING_KEY    => ksort($arranged),
            Order::DESCENDING_KEY   => krsort($arranged),
            Order::ASCENDING_VALUE  => $arranged = $this->ranking->ascending(values: $arranged),
            Order::DESCENDING_VALUE => $arranged = $this->ranking->descending(values: $arranged)
        };

        return $arranged;
    }
}
