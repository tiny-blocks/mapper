<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Nickname
{
    public function __construct(public ?string $value)
    {
    }

    public static function of(?string $value): Nickname
    {
        return new Nickname(value: $value);
    }
}
