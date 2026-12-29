<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Closure;
use Generator;
use NoRewindIterator;
use PDOStatement;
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
        $isReadOnce = $source instanceof PDOStatement || $source instanceof NoRewindIterator;
        $elements = $isReadOnce ? (static fn(): Generator => yield from $source)() : $source;

        return new LazyPipeline(
            source: $elements instanceof Generator
                ? ReplayableGenerator::from(generator: $elements)->elements(...)
                : $elements,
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

    public function pipe(Operation $operation): Pipeline
    {
        return new LazyPipeline(
            source: $this->source,
            stages: Stages::followedBy(stages: $this->stages, operation: $operation)
        );
    }

    public function settled(): ?array
    {
        return null;
    }

    public function elements(): Generator
    {
        /** @var iterable<int|string, TValue> $elements */
        $elements = $this->source instanceof Closure
            ? ($this->source)()
            : $this->source;

        /** @var iterable<int|string, TValue> $result */
        $result = Stages::stream(source: $elements, stages: $this->stages);

        yield from $result;
    }

    public function iterator(): Generator
    {
        return $this->elements();
    }
}
