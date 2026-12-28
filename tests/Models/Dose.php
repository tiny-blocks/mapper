<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'from', encode: 'value')]
final readonly class Dose
{
    private function __construct(private float $value)
    {
    }

    public static function from(float $value): Dose
    {
        return new Dose(value: $value);
    }

    public function value(): float
    {
        return $this->value;
    }
}
