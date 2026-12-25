<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class CalendarEvent
{
    private function __construct(public string $color, public string $title)
    {
    }

    public static function of(string $title, string $color = 'blue'): CalendarEvent
    {
        return new CalendarEvent(color: $color, title: ucfirst($title));
    }
}
