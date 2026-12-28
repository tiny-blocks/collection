<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

use TinyBlocks\Collection\Internal\Comparing\ObjectType;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;
use TinyBlocks\Collection\Internal\Comparing\ReferenceState;

final readonly class SoughtState implements Sought
{
    private function __construct(private ObjectType $type, private object $subject, private ReferenceState $reference)
    {
    }

    public static function from(object $subject): Sought
    {
        $type = ObjectTypes::of(subject: $subject);
        $state = $type->stateOf(subject: $subject);
        $sought = new SoughtState(
            type: $type,
            subject: $subject,
            reference: ReferenceState::from(values: $state)
        );

        return $type->scalarProperties()->hold(state: $state)
            ? new SoughtFlatState(strict: $sought, subject: $subject)
            : $sought;
    }

    public function matches(mixed $candidate): bool
    {
        return $candidate === $this->subject || (
            is_object($candidate)
            && $candidate::class === $this->subject::class
            && $this->reference->matches(values: $this->type->stateOf(subject: $candidate))
        );
    }
}
