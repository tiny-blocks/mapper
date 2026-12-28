<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory(method: 'of')]
final readonly class Greeting
{
    private function __construct(public ?string $text)
    {
    }

    public static function of(?string $text): Greeting
    {
        return new Greeting(text: ($text ?? 'hello'));
    }
}
