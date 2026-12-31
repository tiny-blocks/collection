<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Closure;
use Generator;
use NoRewindIterator;
use PDOStatement;
use TinyBlocks\Collection\Internal\Operations\Operation;
use TinyBlocks\Collection\Internal\Replaying\ReplayableGenerator;

final readonly class LazyPipeline implements Pipeline
{
    private function __construct(private iterable|Closure $source, private array $stages)
    {
    }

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

    public static function fromClosure(Closure $factory): LazyPipeline
    {
        return new LazyPipeline(source: $factory, stages: []);
    }

    public function size(): int
    {
        return iterator_count($this->elements());
    }

    public function pipe(Operation $operation): Pipeline
    {
        return new LazyPipeline(
            source: $this->source,
            stages: Stages::followedBy(stages: $this->stages, operation: $operation)
        );
    }

    public function isEmpty(): bool
    {
        return !$this->elements()->valid();
    }

    public function settled(): ?array
    {
        return null;
    }

    public function elements(): Generator
    {
        $elements = $this->source instanceof Closure
            ? ($this->source)()
            : $this->source;

        $result = Stages::stream(source: $elements, stages: $this->stages);

        yield from $result;
    }

    public function iterator(): Generator
    {
        return $this->elements();
    }
}
