<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use ReflectionClass;

final readonly class ObjectType
{
    /**
     * @param ReflectionClass<object> $reflection
     */
    private function __construct(
        public ObjectKind $kind,
        private ReflectionClass $reflection,
        private ?NativeState $nativeState
    ) {
    }

    public static function from(object $subject): ObjectType
    {
        return new ObjectType(
            kind: ObjectKind::of(subject: $subject),
            reflection: new ReflectionClass($subject),
            nativeState: NativeState::of(subject: $subject)
        );
    }

    public function stateOf(object $subject): array
    {
        $instance = $this->reflection->initializeLazyObject($subject);

        return is_null($this->nativeState)
            ? get_mangled_object_vars($instance)
            : [$this->nativeState->exportedFrom(subject: $instance)];
    }
}
