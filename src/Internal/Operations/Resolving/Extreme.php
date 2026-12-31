<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use Closure;
use TinyBlocks\Collection\Internal\Operations\Transforming\Ranking\NaturalOrder;
use TinyBlocks\Collection\Internal\Operations\Values;

use function is_null;

enum Extreme: int
{
    case LOWEST = -1;
    case HIGHEST = 1;

    public function among(iterable $elements, ?Closure $comparator, mixed $defaultValueIfNotFound): mixed
    {
        $values = is_null($comparator) ? Values::of(elements: $elements) : $elements;
        $compare = ($comparator ?? NaturalOrder::of(values: $values)->comparator());
        $side = $this->value;
        $isFound = false;
        $extreme = $defaultValueIfNotFound;

        foreach ($values as $value) {
            if (!$isFound || ($compare($value, $extreme) <=> 0) === $side) {
                $extreme = $value;
                $isFound = true;
            }
        }

        return $extreme;
    }
}
