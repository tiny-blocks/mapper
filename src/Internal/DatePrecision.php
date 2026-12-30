<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use DateTimeInterface;

enum DatePrecision: string
{
    case SECONDS = 'seconds';
    case MICROSECONDS = 'microseconds';

    public function format(): string
    {
        return match ($this) {
            self::SECONDS      => DateTimeInterface::ATOM,
            self::MICROSECONDS => 'Y-m-d\TH:i:s.uP'
        };
    }

    public function keepsMicroseconds(): bool
    {
        return $this === self::MICROSECONDS;
    }
}
