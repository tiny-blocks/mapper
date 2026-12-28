<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DomainException;
use TinyBlocks\Mapper\Factory;

#[Factory(method: 'between')]
final readonly class Voyage
{
    private function __construct(public Timestamp $arrivesAt, public Timestamp $departsAt)
    {
    }

    public static function between(Timestamp $arrivesAt, Timestamp $departsAt): Voyage
    {
        return $departsAt->isBefore(other: $arrivesAt)
            ? new Voyage(arrivesAt: $arrivesAt, departsAt: $departsAt)
            : throw new DomainException(message: 'A voyage must arrive after it departs.');
    }
}
