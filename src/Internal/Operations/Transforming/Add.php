<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Fusible;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Operation;
use TinyBlocks\Collection\Internal\Operations\Values;

final readonly class Add implements Bulk, Fusible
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

    public function absorbs(Operation $operation): bool
    {
        return $operation instanceof Add;
    }

    public function collect(iterable $elements): array
    {
        return array_merge(Values::of(elements: $elements), $this->newElements->values());
    }

    public function fusedWith(array $operations): Operation
    {
        $following = array_map(static fn(Add $operation): Operands => $operation->newElements, $operations);

        return new Add(newElements: $this->newElements->followedBy(...$following));
    }
}
