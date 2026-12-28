<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use Closure;

final class Find
{
    private function __construct()
    {
    }

    public static function firstMatch(iterable $elements, array $predicates): mixed
    {
        $isSought = count($predicates) === 1
            ? array_first($predicates)
            : static fn(mixed $element): bool => array_any(
                $predicates,
                static fn(Closure $predicate): mixed => $predicate($element)
            );

        foreach ($elements as $element) {
            if ($isSought($element)) {
                return $element;
            }
        }

        return null;
    }
}
