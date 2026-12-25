<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ScalarCodec;

#[ScalarCodec(decode: 'fromText', encode: 'toText')]
final readonly class Tender
{
    private function __construct(public string $amount, public Currency $currency)
    {
    }

    public static function of(string $amount, string $currency): Tender
    {
        return new Tender(amount: $amount, currency: Currency::from($currency));
    }

    public static function fromText(string $text): Tender
    {
        return Tender::of(...explode(' ', $text));
    }

    public function toText(): string
    {
        $template = '%s %s';

        return sprintf($template, $this->amount, $this->currency->value);
    }
}
