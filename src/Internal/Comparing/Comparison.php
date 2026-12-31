<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

final class Comparison
{
    private ?ComparedPairs $pairs = null;

    public function areStatesEqual(array $left, array $right): bool
    {
        foreach ($left as $property => $value) {
            $counterpart = ($right[$property] ?? null);

            if ($value !== $counterpart && !$this->areValuesEqual(left: $value, right: $counterpart)) {
                return false;
            }
        }

        return count($left) === count($right) && array_diff_key($left, $right) === [];
    }

    public function areValuesEqual(mixed $left, mixed $right): bool
    {
        return match (true) {
            is_array($left) && is_array($right)   => $left === $right
                || $this->areStatesEqual(left: $left, right: $right),
            is_object($left) && is_object($right) => $left === $right
                || ($this->pairs ??= new ComparedPairs())->isRepeated(left: $left, right: $right)
                || $this->areObjectsEqual(left: $left, right: $right),
            default                               => $left === $right
        };
    }

    public function areObjectsEqual(object $left, object $right): bool
    {
        $type = ObjectTypes::of(subject: $left);

        if ($left::class !== $right::class) {
            return $type->kind->isDate()
                && ObjectTypes::of(subject: $right)->kind->isDate()
                && $left == $right;
        }

        return match ($type->kind) {
            ObjectKind::DATE,
            ObjectKind::NATIVE     => $left == $right,
            ObjectKind::ENUM,
            ObjectKind::OPAQUE     => false,
            ObjectKind::PLAIN      => $this->areValuesEqual(
                left: $type->stateOf(subject: $left),
                right: $type->stateOf(subject: $right)
            ),
            ObjectKind::HASHABLE,
            ObjectKind::EQUATABLE  => $left->equals($right) === true,
            ObjectKind::COLLECTION => Sequence::of(elements: $left)->matches(
                other: Sequence::of(elements: $right),
                equality: fn(mixed $element, mixed $counterpart): bool => !is_array($element)
                    && $this->areValuesEqual(left: $element, right: $counterpart)
            )
        };
    }
}
