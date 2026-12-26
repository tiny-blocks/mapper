<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Attachment
{
    public function __construct(public mixed $content)
    {
    }
}
