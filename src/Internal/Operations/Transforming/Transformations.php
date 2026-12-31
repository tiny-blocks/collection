<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;

use function count;

final readonly class Transformations
{
    public function __construct(private array $transformations)
    {
    }

    public function merged(): Closure
    {
        $transformations = $this->transformations;

        return match (count($transformations)) {
            1       => $transformations[0],
            default => static function (mixed $value, mixed &$key) use ($transformations): mixed {
                foreach ($transformations as $transformation) {
                    $value = $transformation($value, $key);
                }

                return $value;
            }
        };
    }
}
