<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use Generator;

final class StreamedTail
{
    private function __construct()
    {
    }

    public static function of(Generator $elements, mixed $defaultValueIfNotFound): mixed
    {
        $last = $defaultValueIfNotFound;

        foreach ($elements as $element) {
            $last = $element;
        }

        return $last;
    }
}
