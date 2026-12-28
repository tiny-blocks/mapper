<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Medley
{
    public function __construct(public array $tracks)
    {
    }

    public static function of(mixed ...$tracks): Medley
    {
        return new Medley(tracks: $tracks);
    }
}
