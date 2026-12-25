<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use Closure;

final readonly class Pairing
{
    public function __construct(private Closure $equality)
    {
    }

    public function isComplete(Sequence $left, iterable $right): bool
    {
        $cursor = $left->cursor();

        foreach ($right as $counterpart) {
            $isPaired = $cursor->valid()
                && ($cursor->current() === $counterpart || ($this->equality)($cursor->current(), $counterpart));

            if (!$isPaired) {
                return false;
            }

            $cursor->next();
        }

        return !$cursor->valid();
    }
}
