<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

final readonly class ReceivedValue
{
    public function __construct(private mixed $value)
    {
    }

    public function toString(): string
    {
        return is_scalar($this->value) ? (string) $this->value : get_debug_type($this->value);
    }
}
