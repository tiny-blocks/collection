<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

use TinyBlocks\Collection\Internal\Comparing\Comparison;

final readonly class SoughtObject implements Sought
{
    public function __construct(private object $subject)
    {
    }

    public function matches(mixed $candidate): bool
    {
        return new Comparison()->areValuesEqual(left: $candidate, right: $this->subject);
    }
}
