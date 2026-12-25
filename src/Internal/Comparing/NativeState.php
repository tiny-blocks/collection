<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use ReflectionClass;
use ReflectionMethod;
use Reflector;
use stdClass;
use Throwable;

final readonly class NativeState
{
    private const string EXPORT = '__serialize';
    private const array FULLY_VISIBLE = [stdClass::class, Reflector::class, Throwable::class];

    private function __construct(private string $class)
    {
    }

    public static function of(object $subject): ?NativeState
    {
        $isFullyVisible = array_any(
            self::FULLY_VISIBLE,
            static fn(string $visible): bool => $subject instanceof $visible
        );
        $class = array_find(
            [$subject::class, ...class_parents($subject)],
            static fn(string $class): bool => new ReflectionClass($class)->isInternal()
        );

        return $isFullyVisible || is_null($class) ? null : new NativeState(class: $class);
    }

    public function isHidden(): bool
    {
        return !method_exists($this->class, self::EXPORT);
    }

    public function exportedFrom(object $subject): mixed
    {
        return new ReflectionMethod($this->class, self::EXPORT)->invoke($subject);
    }
}
