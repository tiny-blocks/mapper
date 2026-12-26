<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Ballot
{
    private function __construct(public int $total, public array $votes)
    {
    }

    public static function of(array $votes): Ballot
    {
        return new Ballot(total: array_sum($votes), votes: $votes);
    }
}
