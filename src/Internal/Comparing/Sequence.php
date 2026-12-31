<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Comparing\Sought\Sought;
use TinyBlocks\Collection\Internal\Retention;

final readonly class Sequence
{
    private function __construct(private iterable $elements)
    {
    }

    public static function of(array|object $elements): Sequence
    {
        return new Sequence(elements: is_iterable($elements) ? $elements : []);
    }

    public function holds(Sought $sought): bool
    {
        foreach ($this->elements as $element) {
            if ($sought->matches(candidate: $element)) {
                return true;
            }
        }

        return false;
    }

    public function cursor(): Generator
    {
        yield from $this->elements;
    }

    public function matches(Sequence $other, Closure $equality): bool
    {
        $pairing = new Pairing(equality: $equality);

        return Retention::during(read: fn(): bool => is_array($this->elements) && is_array($other->elements)
            ? $pairing->isCompleteInMemory(left: $this->elements, right: $other->elements)
            : $pairing->isComplete(left: $this, right: $other->elements));
    }
}
