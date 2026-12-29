<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Generator;
use IteratorAggregate;
use ReflectionClass;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\KeyPreservation;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\ScalarCodec;

use function is_array;
use function is_null;
use function is_scalar;

/**
 * @implements IteratorAggregate<array-key, mixed>
 */
final readonly class Serialization implements IteratorAggregate
{
    private const int ENCODE_FLAGS = (JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);

    private function __construct(private array|Generator $elements)
    {
    }

    /**
     * @param Collection<mixed> $collection
     */
    public static function of(
        array|Generator $elements,
        Collection $collection,
        KeyPreservation $keyPreservation
    ): Serialization {
        if ($keyPreservation === KeyPreservation::DISCARD) {
            return new Serialization(elements: iterator_to_array($elements, false));
        }

        $hasCodec = $collection::class !== Collection::class
            && new ReflectionClass($collection)->getAttributes(ScalarCodec::class) !== [];

        return new Serialization(elements: $hasCodec ? Mapper::create()->toArray(source: $collection) : $elements);
    }

    public function toJson(): string
    {
        $json = $this->isPlain() ? json_encode($this->elements, self::ENCODE_FLAGS) : false;

        return $json === false ? Mapper::create()->toJson(source: $this) : $json;
    }

    public function isPlain(): bool
    {
        if (!is_array($this->elements)) {
            return false;
        }

        foreach ($this->elements as $element) {
            if (is_scalar($element) || is_null($element)) {
                continue;
            }

            return false;
        }

        return true;
    }

    public function toArray(): array
    {
        $plain = [];

        foreach ($this->elements as $key => $element) {
            if (!is_scalar($element) && !is_null($element)) {
                return array_replace($plain, Mapper::create()->toArray(source: $this));
            }

            $plain[$key] = $element;
        }

        return $plain;
    }

    public function getIterator(): Generator
    {
        yield from $this->elements;
    }
}
