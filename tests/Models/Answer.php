<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Answer
{
    public function __construct(public ?Question $question)
    {
    }
}
