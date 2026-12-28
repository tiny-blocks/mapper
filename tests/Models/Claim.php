<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Claim
{
    public function __construct(public string $code, public Refunds $refunds)
    {
    }

    public static function of(string $code, Refunds $refunds): Claim
    {
        return new Claim(code: $code, refunds: $refunds);
    }

    public static function none(string $code): null
    {
        return null;
    }
}
