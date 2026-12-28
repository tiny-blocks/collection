<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

use BackedEnum;

final readonly class Comparables
{
    private const string COMPARISON = 'compareTo';

    private function __construct(private array $samples)
    {
    }

    public static function among(array $values): Comparables
    {
        $samples = [];

        foreach ($values as $value) {
            if (!is_object($value)) {
                return new Comparables(samples: []);
            }

            $samples[$value::class] = $value;
        }

        return new Comparables(samples: $samples);
    }

    public function areOfOneEnum(): bool
    {
        return count($this->samples) === 1 && array_last($this->samples) instanceof BackedEnum;
    }

    public function acceptEachOther(): bool
    {
        $methods = array_map(
            static fn(object $sample): OwnMethod => OwnMethod::named(name: self::COMPARISON, subject: $sample),
            $this->samples
        );

        return $methods !== [] && array_all(
            $methods,
            fn(OwnMethod $method): bool => $method->returnsInteger()
                && array_all($this->samples, static fn(object $sample): bool => $method->accepts(subject: $sample))
        );
    }
}
