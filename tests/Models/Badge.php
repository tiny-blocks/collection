<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Badge
{
    public function __construct(private string $code)
    {
    }

    public static function hashCode(): string
    {
        return 'badge';
    }

    public function equals(mixed $other): bool
    {
        return $other instanceof Badge && strtoupper($this->code) === strtoupper($other->code);
    }
}
