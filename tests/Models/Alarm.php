<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory(method: 'from')]
final readonly class Alarm
{
    private function __construct(public Priority $priority)
    {
    }

    public static function from(int $priority): Alarm
    {
        return new Alarm(priority: Priority::from($priority));
    }
}
