<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Sensor
{
    public function __construct(public string $room, public Alarm $alarm)
    {
    }
}
