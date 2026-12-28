<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use Error;

final class Beacon
{
    public static int $attempts = 0;

    public int $id = 7;

    public string $light {
        get => self::fail();
    }

    public static function fail(): never
    {
        $attempt = ++self::$attempts;

        throw new Error("Attempt {$attempt} gave no light.");
    }
}
