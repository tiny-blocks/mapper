<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'fromKilos', encode: 'grams')]
#[ScalarCodec(decode: 'fromGrams', encode: 'grams')]
final readonly class Weight
{
    private function __construct(private int $grams)
    {
    }

    public static function fromGrams(int $grams): Weight
    {
        return new Weight(grams: $grams);
    }

    public static function fromKilos(float $kilos): Weight
    {
        return new Weight(grams: (int) ($kilos * 1000));
    }

    public function grams(): int
    {
        return $this->grams;
    }
}
