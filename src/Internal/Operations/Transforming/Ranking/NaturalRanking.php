<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Ranking;

final readonly class NaturalRanking implements Ranking
{
    public function ascending(array $values): array
    {
        if (!NaturalOrder::isTotalFor(values: $values)) {
            return ComparatorRanking::spaceship()->ascending(values: $values);
        }

        asort($values);

        return $values;
    }

    public function descending(array $values): array
    {
        if (!NaturalOrder::isTotalFor(values: $values)) {
            return ComparatorRanking::spaceship()->descending(values: $values);
        }

        arsort($values);

        return $values;
    }
}
