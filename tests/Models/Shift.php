<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DomainException;
use TinyBlocks\Mapper\Factory;

#[Factory(method: 'between')]
final readonly class Shift
{
    private function __construct(public int $startAt, public int $endAt)
    {
    }

    public static function between(int $startAt, int $endAt = 18): Shift
    {
        return $startAt < $endAt
            ? new Shift(startAt: $startAt, endAt: $endAt)
            : throw new DomainException(message: 'A shift must end after its start.');
    }
}
