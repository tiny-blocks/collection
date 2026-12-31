<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Resolving;

use Closure;

final class Satisfaction
{
    private function __construct()
    {
    }

    public static function byAny(iterable $elements, Closure $predicate): bool
    {
        foreach ($elements as $element) {
            if ($predicate($element)) {
                return true;
            }
        }

        return false;
    }

    public static function byEvery(iterable $elements, Closure $predicate): bool
    {
        foreach ($elements as $element) {
            if (!$predicate($element)) {
                return false;
            }
        }

        return true;
    }
}
