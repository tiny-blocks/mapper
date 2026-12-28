<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Playlist
{
    public function __construct(public array $tracks)
    {
    }

    public static function of(string ...$tracks): Playlist
    {
        return new Playlist(tracks: $tracks);
    }
}
