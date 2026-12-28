<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use ReflectionClass;

final class ObjectType
{
    private ?ScalarProperties $scalarProperties = null;

    /**
     * @param ReflectionClass<object> $reflection
     */
    private function __construct(
        public readonly ObjectKind $kind,
        private readonly ReflectionClass $reflection,
        private readonly ?NativeState $nativeState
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

    public function scalarProperties(): ScalarProperties
    {
        return $this->scalarProperties ??= ScalarProperties::declaredBy(class: $this->reflection);
    }
}
