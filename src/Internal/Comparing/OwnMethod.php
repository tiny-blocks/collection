<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

final readonly class OwnMethod
{
    private const array ACCEPTING_TYPES = ['self', 'mixed', 'object'];

    private function __construct(private ?ReflectionMethod $method)
    {
    }

    public static function named(string $name, object $subject): OwnMethod
    {
        $method = method_exists($subject, $name) ? new ReflectionMethod($subject, $name) : null;

        return new OwnMethod(method: $method?->isPublic() && !$method->isStatic() ? $method : null);
    }

    public function accepts(object $subject): bool
    {
        if ($this->method?->getNumberOfRequiredParameters() !== 1) {
            return false;
        }

        $declared = $this->method->getParameters()[0]->getType();
        $accepted = $declared instanceof ReflectionUnionType ? $declared->getTypes() : [$declared];

        return array_any(
            $accepted,
            static fn(?ReflectionType $type): bool => is_null($type) || (
                $type instanceof ReflectionNamedType
                && (in_array($type->getName(), self::ACCEPTING_TYPES, true) || is_a($subject, $type->getName()))
            )
        );
    }

    public function isDeclaredBy(string $class): bool
    {
        return $this->method?->class === $class;
    }

    public function acceptsNothing(): bool
    {
        return $this->method?->getNumberOfRequiredParameters() === 0;
    }
}
