<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Comparing\Sought\AnySought;
use TinyBlocks\Collection\Internal\Operations\Fusible;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Operation;

final readonly class Remove implements Fusible
{
    private function __construct(private Operands $unwanted)
    {
    }

    public static function element(mixed $element): Remove
    {
        return new Remove(unwanted: Operands::from(values: [$element]));
    }

    public function apply(iterable $elements): Generator
    {
        $sought = AnySought::among(elements: $this->unwanted->values());

        foreach ($elements as $key => $value) {
            if (!$sought->matches(candidate: $value)) {
                yield $key => $value;
            }
        }
    }

    public function absorbs(Operation $operation): bool
    {
        return $operation instanceof Remove;
    }

    public function collect(iterable $elements): array
    {
        return $this->unwanted->haveObjects()
            ? iterator_to_array($this->apply(elements: $elements))
            : $this->collectUnequal(elements: $elements);
    }

    /**
     * @param list<Remove> $operations
     */
    public function fusedWith(array $operations): Operation
    {
        $following = [];

        foreach ($operations as $operation) {
            $following[] = $operation->unwanted;
        }

        return new Remove(unwanted: $this->unwanted->followedBy(...$following));
    }

    /**
     * @param iterable<int|string, mixed> $elements
     * @return array<int|string, mixed>
     */
    private function collectUnequal(iterable $elements): array
    {
        $unwanted = $this->unwanted->values();
        $remaining = [];

        foreach ($elements as $key => $value) {
            if (!in_array($value, $unwanted, true)) {
                $remaining[$key] = $value;
            }
        }

        return $remaining;
    }
}
