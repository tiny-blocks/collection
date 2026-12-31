<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use TinyBlocks\Collection\Internal\Comparing\Comparison;
use TinyBlocks\Collection\Internal\Comparing\Sequence;
use TinyBlocks\Collection\Internal\Comparing\Sought\SoughtElement;
use UnitEnum;

use function is_array;
use function is_object;

final class Equality
{
    private function __construct()
    {
    }

    public static function exists(mixed $element, iterable $elements): bool
    {
        $contents = $element instanceof UnitEnum ? null : $element;

        return is_array($elements) && !is_object($contents)
            ? in_array($element, $elements, true)
            : Sequence::of(elements: $elements)->holds(sought: SoughtElement::from(element: $element));
    }

    public static function between(iterable $left, iterable $right): bool
    {
        return Sequence::of(elements: $left)->matches(
            other: Sequence::of(elements: $right),
            equality: static fn(mixed $element, mixed $counterpart): bool => is_object($element)
                && is_object($counterpart)
                && new Comparison()->areObjectsEqual(left: $element, right: $counterpart)
        );
    }
}
