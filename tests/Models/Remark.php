<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'from', encode: 'value')]
final readonly class Remark
{
    private function __construct(private ?string $value)
    {
    }

    public static function from(?string $value): Remark
    {
        return new Remark(value: $value);
    }

    public function value(): ?string
    {
        return $this->value;
    }
}
