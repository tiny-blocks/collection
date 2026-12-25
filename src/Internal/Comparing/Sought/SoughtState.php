<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

use TinyBlocks\Collection\Internal\Comparing\Comparison;
use TinyBlocks\Collection\Internal\Comparing\ObjectType;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;

final readonly class SoughtState implements Sought
{
    private function __construct(private ObjectType $type, private array $state, private object $subject)
    {
    }

    public static function from(object $subject): Sought
    {
        $type = ObjectTypes::of(subject: $subject);
        $state = $type->stateOf(subject: $subject);
        $sought = new SoughtState(type: $type, state: $state, subject: $subject);
        $isFlat = array_all($state, static fn(mixed $value): bool => is_scalar(($value ?? '')));

        return $isFlat ? new SoughtFlatState(strict: $sought, subject: $subject) : $sought;
    }

    public function matches(mixed $candidate): bool
    {
        if (!is_object($candidate) || $candidate::class !== $this->subject::class) {
            return false;
        }

        $state = $this->type->stateOf(subject: $candidate);

        return $state === $this->state || new Comparison()->areStatesEqual(left: $state, right: $this->state);
    }
}
