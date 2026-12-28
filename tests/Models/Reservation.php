<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Reservation
{
    private function __construct(public ?string $note, public string $room, public int $seats)
    {
    }

    public static function of(string $room, ?string $note = 'none', int $seats = 2): Reservation
    {
        return new Reservation(note: $note, room: $room, seats: $seats);
    }
}
