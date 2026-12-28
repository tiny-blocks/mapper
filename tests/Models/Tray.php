<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Tray
{
    public function __construct(public Batch $batch)
    {
    }

    public static function of(Batch $batch): Tray
    {
        return new Tray(batch: $batch);
    }
}
