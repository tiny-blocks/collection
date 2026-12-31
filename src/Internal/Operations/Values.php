<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

use function is_array;

final class Values
{
    private function __construct()
    {
    }

    public static function of(iterable $elements): array
    {
        return is_array($elements) ? array_values($elements) : iterator_to_array($elements, false);
    }
}
