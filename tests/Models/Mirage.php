<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'fromText', encode: 'toText')]
final readonly class Mirage
{
    public function __construct(public string $text)
    {
    }

    public static function fromText(string $text): Title
    {
        return new Title(title: $text);
    }

    public function toText(): string
    {
        return $this->text;
    }
}
