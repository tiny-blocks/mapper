<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'from', encode: 'value')]
final readonly class Serial
{
    private function __construct(private int|string $value)
    {
    }

    public static function from(int|string $value): Serial
    {
        return new Serial(value: $value);
    }

    public function value(): int|string
    {
        return $this->value;
    }
}
