<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Ranking;

use TinyBlocks\Collection\Internal\Comparing\Comparables;

enum NaturalOrder: string
{
    case NATIVE = 'native';
    case SPACESHIP = 'spaceship';
    case COMPARE_TO = 'compare_to';
    case ENUM_VALUE = 'enum_value';

    public static function of(array $values): NaturalOrder
    {
        if (NativeRanking::isTotalFor(values: $values)) {
            return NaturalOrder::NATIVE;
        }

        $comparables = Comparables::among(values: $values);

        return match (true) {
            $comparables->areOfOneEnum()    => NaturalOrder::ENUM_VALUE,
            $comparables->acceptEachOther() => NaturalOrder::COMPARE_TO,
            default                         => NaturalOrder::SPACESHIP
        };
    }

    public function ranking(): Ranking
    {
        return match ($this) {
            NaturalOrder::NATIVE     => new NativeRanking(),
            NaturalOrder::SPACESHIP  => new ComparatorRanking(
                comparator: static fn(mixed $first, mixed $second): int => ($first <=> $second)
            ),
            NaturalOrder::COMPARE_TO => new ComparatorRanking(
                comparator: static fn(object $first, object $second): int => ($first->compareTo($second) <=> 0)
            ),
            NaturalOrder::ENUM_VALUE => new EnumRanking()
        };
    }
}
