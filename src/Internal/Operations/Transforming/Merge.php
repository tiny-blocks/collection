<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use ReflectionMethod;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\Internal\Operations\Fusible;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Operation;

use function is_array;
use function is_null;

final readonly class Merge implements Fusible
{
    private function __construct(private Operands $others)
    {
    }

    public static function with(iterable $other, ?array $settled): Merge
    {
        $isAsIterated = !is_null($settled) && new ReflectionMethod($other, 'getIterator')->class === Collection::class;

        return new Merge(others: Operands::from(values: [$isAsIterated ? $settled : $other]));
    }

    public function apply(iterable $elements): Generator
    {
        foreach ([$elements, ...$this->others->values()] as $source) {
            foreach ($source as $value) {
                yield $value;
            }
        }
    }

    public function absorbs(Operation $operation): bool
    {
        return $operation instanceof Merge;
    }

    public function collect(iterable $elements): array
    {
        $sources = [$elements, ...$this->others->values()];

        return array_all($sources, static fn(iterable $source): bool => is_array($source))
            ? array_merge(...array_map(array_values(...), $sources))
            : iterator_to_array($this->apply(elements: $elements));
    }

    /**
     * @param list<Merge> $operations
     */
    public function fusedWith(array $operations): Operation
    {
        $following = [];

        foreach ($operations as $operation) {
            $following[] = $operation->others;
        }

        return new Merge(others: $this->others->followedBy(...$following));
    }
}
