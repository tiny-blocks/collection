<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

final readonly class ReferenceState
{
    private function __construct(private array $values, private array $scalars)
    {
    }

    public static function from(array $values): ReferenceState
    {
        return new ReferenceState(values: $values, scalars: array_filter($values, is_scalar(...)));
    }

    public function matches(array $values): bool
    {
        $isIdentical = $values === $this->values;

        foreach ($this->scalars as $property => $scalar) {
            if ($scalar !== ($values[$property] ?? null)) {
                return $isIdentical;
            }
        }

        return $isIdentical || new Comparison()->areStatesEqual(left: $values, right: $this->values);
    }
}
