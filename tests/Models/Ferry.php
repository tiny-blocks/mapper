<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Ferry
{
    private function __construct(public int $decks, public string $homePort)
    {
    }

    public static function of(string $homePort): Ferry
    {
        return new Ferry(decks: 1, homePort: $homePort);
    }
}
