<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Repeatable;

final readonly class Add implements Bulk, Repeatable
{
    private function __construct(private Operands $newElements)
    {
    }

    public static function these(array $newElements): Add
    {
        return new Add(newElements: Operands::from(values: $newElements));
    }

    public function apply(iterable $elements): Generator
    {
        foreach ($elements as $value) {
            yield $value;
        }

        foreach ($this->newElements->values() as $value) {
            yield $value;
        }
    }

    public function operands(): Operands
    {
        return $this->newElements;
    }

    public function applyToAll(array $elements): array
    {
        return array_merge(array_values($elements), $this->newElements->values());
    }

    public function extendedWith(Operands $operands): Add
    {
        return new Add(newElements: $this->newElements->followedBy(operands: $operands));
    }
}
