<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

final readonly class SoughtEquatable implements Sought
{
    public function __construct(private object $subject)
    {
    }

    public function matches(mixed $candidate): bool
    {
        return $candidate === $this->subject || (
            is_object($candidate)
            && $candidate::class === $this->subject::class
            && $candidate->equals($this->subject) === true
        );
    }
}
