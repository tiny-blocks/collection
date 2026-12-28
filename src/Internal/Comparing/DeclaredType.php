<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use ReflectionType;

final readonly class DeclaredType
{
    private const string ANY = 'mixed';
    private const string OWNER = 'self';
    private const string INTEGER = 'int';
    private const array SCALARS = ['int', 'bool', 'null', 'true', 'false', 'float', 'string'];
    private const array ANY_OBJECT = ['mixed', 'object'];

    private function __construct(private array $names)
    {
    }

    public static function from(?ReflectionType $type, string $owner): DeclaredType
    {
        $names = explode('|', ltrim((string)($type ?? self::ANY), '?'));

        return new DeclaredType(names: array_map(
            static fn(string $name): string => $name === self::OWNER ? $owner : $name,
            $names
        ));
    }

    public function admits(object $subject): bool
    {
        return array_any(
            $this->names,
            static fn(string $name): bool => in_array($name, self::ANY_OBJECT, true) || is_a($subject, $name)
        );
    }

    public function isScalar(): bool
    {
        return array_diff($this->names, self::SCALARS) === [];
    }

    public function isIntegerOrAny(): bool
    {
        return array_diff($this->names, [self::INTEGER, self::ANY]) === [];
    }
}
