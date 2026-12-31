<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Fusible;
use TinyBlocks\Collection\Internal\Operations\Operation;

use function array_last;

final readonly class ElementwisePass implements Fusible
{
    public function __construct(private array $operations)
    {
    }

    public function apply(iterable $elements): Generator
    {
        return $this->merged()->apply(elements: $elements);
    }

    public function merged(): Operation
    {
        $predicates = [];
        $transformations = [];

        foreach ($this->operations as $operation) {
            if ($operation->selects()) {
                array_push($predicates, ...$operation->closures());
                continue;
            }

            array_push($transformations, ...$operation->closures());
        }

        $predicate = new Predicates(predicates: $predicates)->merged();
        $transformation = new Transformations(transformations: $transformations)->merged();

        return match (true) {
            $predicates === []      => new Map(transformations: [$transformation]),
            $transformations === [] => new Filter(predicates: [$predicate]),
            default                 => new Refined(predicate: $predicate, transformation: $transformation)
        };
    }

    public function absorbs(Operation $operation): bool
    {
        return array_last($this->operations)->absorbs(operation: $operation);
    }

    public function collect(iterable $elements): array
    {
        return $this->merged()->collect(elements: $elements);
    }

    public function fusedWith(array $operations): Operation
    {
        return new ElementwisePass(operations: array_merge($this->operations, $operations));
    }
}
