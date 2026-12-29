<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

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

    /**
     * @param iterable<int|string, mixed> $elements
     */
    public static function exists(mixed $element, iterable $elements): bool
    {
        $contents = $element instanceof UnitEnum ? null : $element;

        return is_array($elements) && !is_object($contents)
            ? in_array($element, $elements, true)
            : Sequence::of(elements: $elements)->holds(sought: SoughtElement::from(element: $element));
    }
}
