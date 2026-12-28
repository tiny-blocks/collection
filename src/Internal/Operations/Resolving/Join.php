<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

final class Join
{
    private function __construct()
    {
    }

    public static function elements(iterable $elements, string $separator): string
    {
        return implode($separator, is_array($elements) ? $elements : iterator_to_array($elements, false));
    }
}
