<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Fusible;
use TinyBlocks\Collection\Internal\Operations\Operation;

use function array_last;
use function array_pop;
use function array_slice;
use function is_array;

final class Stages
{
    private function __construct()
    {
    }

    public static function stream(iterable $source, array $stages): iterable
    {
        $elements = $source;

        foreach ($stages as $stage) {
            $elements = $stage->apply(elements: $elements);
        }

        return $elements;
    }

    public static function collect(array $source, array $stages): array
    {
        $last = array_pop($stages);
        $elements = $source;

        foreach ($stages as $stage) {
            $elements = is_array($elements) && $stage instanceof Bulk
                ? $stage->collect(elements: $elements)
                : $stage->apply(elements: $elements);
        }

        return $last->collect(elements: $elements);
    }

    public static function followedBy(array $stages, Operation $operation): array
    {
        $latest = array_last($stages);

        return $latest instanceof Fusible && $latest->absorbs(operation: $operation)
            ? [...array_slice($stages, 0, -1), $latest->fusedWith(operations: [$operation])]
            : [...$stages, $operation];
    }
}
