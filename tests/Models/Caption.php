<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class Caption
{
    public ?string $credit = 'nobody' {
        get => "{$this->credit}" === 'nobody' ? null : 'somebody';
    }

    public string $headline = 'final' {
        get => strtoupper("{$this->headline}");
    }
}
