<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

final readonly class TypeName
{
    public function __construct(private string $type)
    {
    }

    public function toString(): string
    {
        return explode("\0", $this->type)[0];
    }
}
