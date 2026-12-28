<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Route
{
    public function __construct(public string $name, public array $stops)
    {
    }

    public static function of(Point ...$stops): Route
    {
        return new Route(name: 'main', stops: $stops);
    }
}
