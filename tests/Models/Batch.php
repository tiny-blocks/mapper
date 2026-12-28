<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'from', encode: 'value')]
final readonly class Batch
{
    private function __construct(private int|array $value)
    {
    }

    public static function from(int|array $value): Batch
    {
        return new Batch(value: $value);
    }

    public function value(): int|array
    {
        return $this->value;
    }
}
