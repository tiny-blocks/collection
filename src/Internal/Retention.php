<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Closure;

final class Retention
{
    private static int $readers = 0;

    private function __construct()
    {
    }

    /**
     * @template TOutcome
     * @param Closure(): TOutcome $read
     * @return TOutcome
     */
    public static function during(Closure $read): mixed
    {
        Retention::$readers++;

        try {
            return $read();
        } finally {
            Retention::$readers--;
        }
    }

    public static function isRequired(): bool
    {
        return Retention::$readers > 0;
    }
}
