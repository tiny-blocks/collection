<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use TinyBlocks\Collection\Internal\Comparing\Sequence;
use TinyBlocks\Collection\Internal\Comparing\Sought\SoughtElement;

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
        return is_array($elements) && !is_object($element)
            ? in_array($element, $elements, true)
            : Sequence::of(elements: $elements)->holds(sought: SoughtElement::from(element: $element));
    }
}
