<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

trait Chained
{
    public ?self $previous = null;

    public static function following(string $hash, ?self $previous): Block
    {
        $block = new Block();
        $block->hash = strtoupper($hash);
        $block->previous = $previous;

        return $block;
    }
}
