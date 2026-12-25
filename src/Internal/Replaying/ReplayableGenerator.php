<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Replaying;

use Generator;
use TinyBlocks\Collection\Internal\Retention;

final class ReplayableGenerator
{
    private ?BufferedElements $buffered = null;

    private function __construct(private readonly Generator $generator)
    {
    }

    public static function from(Generator $generator): ReplayableGenerator
    {
        return new ReplayableGenerator(generator: $generator);
    }

    public function elements(): iterable
    {
        if (Retention::isRequired()) {
            $this->buffered ??= new BufferedElements(buffer: GeneratorBuffer::over(generator: $this->generator));
        }

        return ($this->buffered ?? $this->generator);
    }
}
