<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Hashing;

use DateTimeImmutable;
use DateTimeInterface;
use Generator;
use TinyBlocks\Collection\Internal\Comparing\ObjectKind;
use TinyBlocks\Collection\Internal\Comparing\ObjectTypes;

final class Content
{
    private const string MOMENT = 'U.u';

    private function __construct()
    {
    }

    public static function of(array|object $value): Generator
    {
        if (is_array($value)) {
            ksort($value, SORT_STRING);

            yield from array_keys($value);
            yield from $value;

            return;
        }

        $type = ObjectTypes::of(subject: $value);

        yield $type->kind === ObjectKind::DATE ? DateTimeInterface::class : $value::class;
        yield from match ($type->kind) {
            ObjectKind::DATE       => [DateTimeImmutable::createFromInterface($value)->format(self::MOMENT)],
            ObjectKind::ENUM       => [$value->name],
            ObjectKind::PLAIN      => Content::of(value: $type->stateOf(subject: $value)),
            ObjectKind::HASHABLE   => [$value->hashCode()],
            ObjectKind::COLLECTION => $value,
            default                => []
        };
    }
}
