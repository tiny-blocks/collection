<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;
use TinyBlocks\Collection\Internal\Replaying\ReplayableGenerator;

/**
 * @template TValue
 * @implements Pipeline<TValue>
 */
final readonly class LazyPipeline implements Pipeline
{
    /**
     * @param list<Operation<int|string, mixed>> $stages
     */
    private function __construct(private iterable|Closure $source, private array $stages)
    {
    }

    /**
     * @template TElement
     * @param iterable<TElement> $source
     * @return LazyPipeline<TElement>
     */
    public static function from(iterable $source): LazyPipeline
    {
        return new LazyPipeline(
            source: $source instanceof Generator
                ? ReplayableGenerator::from(generator: $source)->elements(...)
                : $source,
            stages: []
        );
    }

    /**
     * @template TElement
     * @param Closure(): iterable<TElement> $factory
     * @return LazyPipeline<TElement>
     */
    public static function fromClosure(Closure $factory): LazyPipeline
    {
        return new LazyPipeline(source: $factory, stages: []);
    }

    public function last(mixed $defaultValueIfNotFound): mixed
    {
        $last = $defaultValueIfNotFound;

        foreach ($this->process() as $element) {
            $last = $element;
        }

        return $last;
    }

    public function pipe(Operation $operation): Pipeline
    {
        return new LazyPipeline(
            source: $this->source,
            stages: Stages::of(operations: $this->stages)->followedBy(operation: $operation)->operations
        );
    }

    public function count(): int
    {
        return iterator_count($this->process());
    }

    public function first(mixed $defaultValueIfNotFound): mixed
    {
        foreach ($this->process() as $element) {
            return $element;
        }

        return $defaultValueIfNotFound;
    }

    public function getBy(int $index, mixed $defaultValueIfNotFound): mixed
    {
        if ($index < 0) {
            return $defaultValueIfNotFound;
        }

        $position = 0;

        foreach ($this->process() as $element) {
            if ($position++ === $index) {
                return $element;
            }
        }

        return $defaultValueIfNotFound;
    }

    public function isEmpty(): bool
    {
        return !$this->process()->valid();
    }

    public function process(): Generator
    {
        /** @var iterable<int|string, TValue> $elements */
        $elements = $this->source instanceof Closure
            ? ($this->source)()
            : $this->source;

        /** @var iterable<int, TValue> $result */
        $result = Stages::of(operations: $this->stages)->streamFrom(source: $elements);

        yield from $result;
    }

    public function elements(): Generator
    {
        return $this->process();
    }
}
