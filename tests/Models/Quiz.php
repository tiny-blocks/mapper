<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Quiz
{
    public function __construct(public string $title, public Question $question)
    {
    }
}
