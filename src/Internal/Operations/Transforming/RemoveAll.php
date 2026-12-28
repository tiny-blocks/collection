<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Collecting;

final readonly class RemoveAll implements Collecting
{
    private function __construct(private ?Closure $predicate)
    {
    }

    public static function matching(?Closure $predicate): RemoveAll
    {
        return new RemoveAll(predicate: $predicate);
    }

    public function apply(iterable $elements): Generator
    {
        foreach ($elements as $key => $value) {
            if (is_null($this->predicate) || ($this->predicate)($value)) {
                continue;
            }

            yield $key => $value;
        }
    }

    public function collect(iterable $elements): array
    {
        $collected = [];

        foreach ($elements as $key => $value) {
            if (is_null($this->predicate) || ($this->predicate)($value)) {
                continue;
            }

            $collected[$key] = $value;
        }

        return $collected;
    }
}
