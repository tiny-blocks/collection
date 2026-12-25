<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

final readonly class AnySought implements Sought
{
    private function __construct(private array $alternatives)
    {
    }

    public static function among(array $elements): AnySought
    {
        return new AnySought(alternatives: array_map(SoughtElement::from(...), $elements));
    }

    public function matches(mixed $candidate): bool
    {
        foreach ($this->alternatives as $sought) {
            if ($sought->matches(candidate: $candidate)) {
                return true;
            }
        }

        return false;
    }
}
