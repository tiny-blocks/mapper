<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;

final readonly class Thermostat
{
    private function __construct(public bool $active, public DateTimeImmutable|array $setting)
    {
    }

    public static function of(bool $active, DateTimeImmutable|array $setting): Thermostat
    {
        return new Thermostat(active: $active, setting: $setting);
    }
}
