<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use ReflectionMethod;

final readonly class OwnMethod
{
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

        return DeclaredType::from(
            type: $this->method->getParameters()[0]->getType(),
            owner: $this->method->class
        )->admits(subject: $subject);
    }

    public function isDeclaredBy(string $class): bool
    {
        return $this->method?->class === $class;
    }

    public function acceptsNothing(): bool
    {
        return $this->method?->getNumberOfRequiredParameters() === 0;
    }

    public function returnsInteger(): bool
    {
        return !is_null($this->method) && DeclaredType::from(
            type: $this->method->getReturnType(),
            owner: $this->method->class
        )->isIntegerOrAny();
    }
}
