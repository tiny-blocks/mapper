<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use AllowDynamicProperties;

#[AllowDynamicProperties]
final class Dial
{
    public static int $turns = 0;

    public string $position {
        get => self::turn() . "{$this->position}";
    }

    public static function turn(): string
    {
        self::$turns++;

        return 'turned ';
    }

    public function mark(string $name, string $value): void
    {
        $this->{$name} = $value;
    }
}
