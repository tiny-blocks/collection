<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

use DateTimeInterface;
use TinyBlocks\Collection\Internal\Comparing\ObjectKind;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;

final readonly class SoughtDate implements Sought
{
    public function __construct(private object $subject)
    {
    }

    public function matches(mixed $candidate): bool
    {
        return $candidate === $this->subject || (
            $candidate instanceof DateTimeInterface
            && ($candidate::class === $this->subject::class
                || ObjectTypes::of(subject: $candidate)->kind === ObjectKind::DATE)
            && $candidate == $this->subject
        );
    }
}
