<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'from', encode: 'value')]
final readonly class Payload
{
    private function __construct(private mixed $value)
    {
    }

    public static function from(mixed $value): Payload
    {
        return new Payload(value: $value);
    }

    public function value(): mixed
    {
        return $this->value;
    }
}
