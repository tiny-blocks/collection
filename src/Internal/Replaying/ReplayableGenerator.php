<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Replaying;

use Generator;

final readonly class ReplayableGenerator
{
    private function __construct(private SinglePass $pass)
    {
    }

    public static function from(Generator $generator): ReplayableGenerator
    {
        return new ReplayableGenerator(pass: SinglePass::over(generator: $generator));
    }

    public function elements(): Generator
    {
        $buffer = $this->pass->buffer();

        if (!is_null($buffer)) {
            return yield from $buffer->elements(start: 0);
        }

        $generator = $this->pass->unread();

        if (!$generator->valid()) {
            return $generator->getReturn();
        }

        yield $generator->key() => $generator->current();

        yield from $this->pass->afterFirst();
    }
}
