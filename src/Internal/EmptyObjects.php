<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

enum EmptyObjects: string
{
    case DISCARD = 'discard';
    case PRESERVE = 'preserve';

    public function arePreserved(): bool
    {
        return $this === self::PRESERVE;
    }
}
