<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;

use function is_null;

/**
 * @template TValue
 * @implements Pipeline<TValue>
 */
final class EagerPipeline implements Pipeline
{
    private const string SERIALIZED_KEY = "\0" . self::class . "\0materialization";

    /** @var array<int|string, TValue> */
    private array $source = [];

    /** @var list<Operation<int|string, mixed>> */
    private array $stages = [];

    /** @var Materialization<TValue>|null */
    private ?Materialization $materialization = null;

    /**
     * @param array<int|string, TValue> $source
     * @param list<Operation<int|string, mixed>> $stages
     */
    private function __construct(array $source, array $stages)
    {
        $this->source = $source;
        $this->stages = $stages;
    }

    /**
     * @template TElement
     * @param array<int|string, TElement> $elements
     * @return EagerPipeline<TElement>
     */
    public static function from(array $elements): EagerPipeline
    {
        return new EagerPipeline(source: $elements, stages: []);
    }

    public function pipe(Operation $operation): Pipeline
    {
        $this->restore();

        return new EagerPipeline(
            source: $this->source,
            stages: Stages::followedBy(stages: $this->stages, operation: $operation)
        );
    }

    private function restore(): void
    {
        if (is_null($this->materialization)) {
            return;
        }

        $this->source = $this->materialization->elements();
        $this->stages = $this->materialization->stages();
        $this->materialization = null;
    }

    public function settled(): ?array
    {
        $this->restore();

        return $this->stages === [] ? $this->source : null;
    }

    public function elements(): array
    {
        $this->restore();

        if ($this->stages !== []) {
            /** @var array<int|string, TValue> $collected */
            $collected = Stages::collect(source: $this->source, stages: $this->stages);
            $this->source = $collected;
            $this->stages = [];
        }

        return $this->source;
    }

    public function iterator(): Generator
    {
        yield from $this->elements();
    }

    public function __wakeup(): void
    {
        $this->restore();
    }

    public function __serialize(): array
    {
        return [self::SERIALIZED_KEY => Materialization::from(elements: $this->elements())];
    }
}
