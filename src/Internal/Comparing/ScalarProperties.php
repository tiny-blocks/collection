<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use ReflectionClass;

final readonly class ScalarProperties
{
    private function __construct(private array $names)
    {
    }

    /**
     * @param ReflectionClass<object> $class
     */
    public static function declaredBy(ReflectionClass $class): ScalarProperties
    {
        $names = [];

        for ($owner = $class; $owner !== false; $owner = $owner->getParentClass()) {
            foreach ($owner->getProperties() as $property) {
                $type = DeclaredType::from(type: $property->getType(), owner: $owner->getName());
                $names[$property->getMangledName()] = $type->isScalar();
            }
        }

        return new ScalarProperties(names: array_filter($names));
    }

    public function hold(array $state): bool
    {
        return array_all($state, fn(mixed $value, int|string $name): bool => isset($this->names[$name])
            || is_null($value)
            || is_bool($value));
    }
}
