<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use ArrayIterator;
use IteratorAggregate;
use TinyBlocks\Mapper\ScalarCodec;
use Traversable;

/** @implements IteratorAggregate<int, string> */
#[ScalarCodec(decode: 'from', encode: 'toString')]
final readonly class Barcode implements IteratorAggregate
{
    private function __construct(private string $digits)
    {
    }

    public static function from(string $digits): Barcode
    {
        return new Barcode(digits: $digits);
    }

    public function toString(): string
    {
        return $this->digits;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator(str_split($this->digits));
    }
}
