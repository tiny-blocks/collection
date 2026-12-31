<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Elementwise;

use function is_null;

final readonly class RemoveAll implements Elementwise
{
    use ElementwiseFusion;

    private function __construct(private ?Closure $predicate)
    {
    }

    public static function matching(?Closure $predicate): RemoveAll
    {
        return new RemoveAll(predicate: $predicate);
    }

    public function apply(iterable $elements): Generator
    {
        $predicate = $this->predicate;

        foreach ($elements as $key => $value) {
            if (!is_null($predicate) && !$predicate($value)) {
                yield $key => $value;
            }
        }
    }

    public function selects(): bool
    {
        return true;
    }

    public function collect(iterable $elements): array
    {
        $collected = [];
        $predicate = $this->predicate;

        foreach ($elements as $key => $value) {
            if (!is_null($predicate) && !$predicate($value)) {
                $collected[$key] = $value;
            }
        }

        return $collected;
    }

    public function closures(): array
    {
        $predicate = $this->predicate;

        return [static fn(mixed &$value): bool => !is_null($predicate) && !$predicate($value)];
    }
}
