<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Handle
{
    public function __construct(public string $value)
    {
    }

    public static function of(string $name): Handle
    {
        return new Handle(value: strtolower($name));
    }
}
