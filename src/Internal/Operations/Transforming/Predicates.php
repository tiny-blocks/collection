<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;

use function count;

final readonly class Predicates
{
    public function __construct(private array $predicates)
    {
    }

    public function merged(): Closure
    {
        $predicates = $this->predicates;

        return match (count($predicates)) {
            1       => $predicates[0],
            default => static function (mixed &$value, mixed &$key) use ($predicates): bool {
                foreach ($predicates as $predicate) {
                    if (!$predicate($value, $key)) {
                        return false;
                    }
                }

                return true;
            }
        };
    }
}
