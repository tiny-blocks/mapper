<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'fromColors', encode: 'toColors')]
final readonly class Palette
{
    private function __construct(private string $colors)
    {
    }

    public static function fromColors(array $colors): Palette
    {
        return new Palette(colors: implode(',', $colors));
    }

    public function toColors(): array
    {
        return explode(',', $this->colors);
    }
}
