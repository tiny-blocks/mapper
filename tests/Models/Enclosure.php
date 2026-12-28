<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Enclosure
{
    public function __construct(public Serial $serial)
    {
    }

    public static function of(Serial $serial): Enclosure
    {
        return new Enclosure(serial: $serial);
    }
}
