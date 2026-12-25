<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Question
{
    public function __construct(public ?Answer $answer)
    {
    }
}
