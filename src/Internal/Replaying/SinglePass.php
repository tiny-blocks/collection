<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Replaying;

use Exception;
use Generator;
use TinyBlocks\Collection\Exceptions\GeneratorAlreadyRead;
use TinyBlocks\Collection\Internal\Retention;

final class SinglePass
{
    private ?GeneratorBuffer $buffer = null;

    private function __construct(private ?Generator $generator)
    {
    }

    public static function over(Generator $generator): SinglePass
    {
        return new SinglePass(generator: $generator);
    }

    public function buffer(): ?GeneratorBuffer
    {
        if (is_null($this->buffer) && Retention::isRequired()) {
            $this->buffer = GeneratorBuffer::over(generator: $this->unread());
            $this->generator = null;
        }

        return $this->buffer;
    }

    public function unread(): Generator
    {
        $generator = $this->generator;

        if (is_null($generator)) {
            throw new GeneratorAlreadyRead();
        }

        if ($generator->valid()) {
            return $generator;
        }

        try {
            $generator->rewind();
        } catch (Exception) {
            throw new GeneratorAlreadyRead();
        }

        return $generator;
    }

    public function afterFirst(): iterable
    {
        if (!is_null($this->buffer)) {
            return $this->buffer->elements(start: 1);
        }

        $generator = $this->unread();
        $this->generator = null;
        $generator->next();

        return $generator->valid() ? $generator : [];
    }
}
