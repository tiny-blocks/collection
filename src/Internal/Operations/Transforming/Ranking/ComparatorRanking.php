<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Ranking;

use Closure;

final readonly class ComparatorRanking implements Ranking
{
    public function __construct(private Closure $comparator)
    {
    }

    public static function spaceship(): ComparatorRanking
    {
        return new ComparatorRanking(comparator: static fn(mixed $first, mixed $second): int => ($first <=> $second));
    }

    public function ascending(array $values): array
    {
        uasort($values, $this->comparator);

        return $values;
    }

    public function descending(array $values): array
    {
        uasort($values, fn(mixed $first, mixed $second): int => ($this->comparator)($second, $first));

        return $values;
    }
}
