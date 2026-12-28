<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'from', encode: 'value')]
final class Raw
{
    public mixed $value = null;

    public static function from(): Raw
    {
        return new Raw();
    }

    public function value(): mixed
    {
        return $this->value;
    }
}
