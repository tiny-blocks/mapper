<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Voucher
{
    private function __construct(public string $code)
    {
    }

    public static function fromAny(mixed $code): Voucher
    {
        return new Voucher(code: $code);
    }

    public static function fromRow(array $code): Voucher
    {
        return new Voucher(code: $code['code']);
    }
}
