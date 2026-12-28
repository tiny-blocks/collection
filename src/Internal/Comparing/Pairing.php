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

    public function isCompleteInMemory(array $left, array $right): bool
    {
        if (count($left) !== count($right)) {
            return false;
        }

        $counterparts = array_values($right);

        foreach (array_values($left) as $position => $element) {
            $counterpart = $counterparts[$position];

            if ($element !== $counterpart && !($this->equality)($element, $counterpart)) {
                return false;
            }
        }

        return true;
    }
}
