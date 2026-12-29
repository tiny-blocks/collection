<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use TinyBlocks\Collection\Internal\Comparing\Sought\SoughtElement;
use TinyBlocks\Collection\Internal\Hashing\Fingerprint;

use function abs;
use function is_array;
use function is_float;
use function is_object;

final class Occurrences
{
    /**
     * @var array<string, non-empty-list<mixed>>
     */
    private array $elements = [];

    public function isFirst(mixed $element): bool
    {
        $hash = match (true) {
            is_array($element),
            is_object($element) => Fingerprint::of(elements: [$element]),
            is_float($element)  => serialize(abs($element)),
            default             => serialize($element)
        };
        $isKnown = Sequence::of(elements: ($this->elements[$hash] ?? []))
            ->holds(sought: SoughtElement::from(element: $element));

        if (!$isKnown) {
            $this->elements[$hash][] = $element;
        }

        return !$isKnown;
    }
}
