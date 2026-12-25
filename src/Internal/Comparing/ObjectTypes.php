<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

final class ObjectTypes
{
    /** @var array<class-string, ObjectType> */
    private static array $known = [];

    private function __construct()
    {
    }

    public static function of(object $subject): ObjectType
    {
        return ObjectTypes::$known[$subject::class] ??= ObjectType::from(subject: $subject);
    }
}
