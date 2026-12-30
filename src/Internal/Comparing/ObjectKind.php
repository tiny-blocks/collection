<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use BcMath\Number;
use Closure;
use DateTimeInterface;
use TinyBlocks\Collection\Collection;
use UnitEnum;

enum ObjectKind: string
{
    case DATE = 'date';
    case ENUM = 'enum';
    case PLAIN = 'plain';
    case NATIVE = 'native';
    case OPAQUE = 'opaque';
    case HASHABLE = 'hashable';
    case EQUATABLE = 'equatable';
    case COLLECTION = 'collection';

    public static function of(object $subject): ObjectKind
    {
        $equality = OwnMethod::named(name: 'equals', subject: $subject);
        $isEquatable = $equality->accepts(subject: $subject);
        $hash = OwnMethod::named(name: 'hashCode', subject: $subject);
        $isHashable = $isEquatable && $hash->acceptsNothing() && !$hash->isDeclaredBy(class: Collection::class);

        return match (true) {
            $subject instanceof UnitEnum                            => ObjectKind::ENUM,
            $equality->isDeclaredBy(class: Collection::class)       => ObjectKind::COLLECTION,
            $isHashable                                             => ObjectKind::HASHABLE,
            $subject instanceof DateTimeInterface                   => ObjectKind::DATE,
            $isEquatable                                            => ObjectKind::EQUATABLE,
            $subject instanceof Closure, $subject instanceof Number => ObjectKind::NATIVE,
            NativeState::of(subject: $subject)?->isHidden() === true => ObjectKind::OPAQUE,
            default                                                 => ObjectKind::PLAIN
        };
    }

    public function isDate(): bool
    {
        return $this === ObjectKind::DATE;
    }
}
