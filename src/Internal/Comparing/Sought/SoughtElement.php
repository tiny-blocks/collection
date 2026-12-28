<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

use TinyBlocks\Collection\Internal\Comparing\ObjectKind;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;

final class SoughtElement
{
    private function __construct()
    {
    }

    public static function from(mixed $element): Sought
    {
        if (!is_object($element)) {
            return new SoughtValue(value: $element);
        }

        return match (ObjectTypes::of(subject: $element)->kind) {
            ObjectKind::PLAIN      => SoughtState::from(subject: $element),
            ObjectKind::HASHABLE,
            ObjectKind::EQUATABLE  => new SoughtEquatable(subject: $element),
            ObjectKind::DATE       => new SoughtDate(subject: $element),
            ObjectKind::ENUM,
            ObjectKind::OPAQUE     => new SoughtValue(value: $element),
            ObjectKind::NATIVE,
            ObjectKind::COLLECTION => new SoughtObject(subject: $element)
        };
    }
}
