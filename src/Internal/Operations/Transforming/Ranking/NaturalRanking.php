<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Ranking;

final readonly class NaturalRanking implements Ranking
{
    public function ascending(array $values): array
    {
        return NaturalOrder::of(values: $values)->ranking()->ascending(values: $values);
    }

    public function descending(array $values): array
    {
        return NaturalOrder::of(values: $values)->ranking()->descending(values: $values);
    }
}
