<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

final readonly class SoughtFlatState implements Sought
{
    public function __construct(private Sought $strict, private object $subject)
    {
    }

    public function matches(mixed $candidate): bool
    {
        return is_object($candidate)
            && $candidate::class === $this->subject::class
            && $candidate == $this->subject
            && $this->strict->matches(candidate: $candidate);
    }
}
