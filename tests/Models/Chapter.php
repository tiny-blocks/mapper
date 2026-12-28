<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Chapter
{
    public function __construct(public Title $title)
    {
    }

    public static function of(Title $title): Chapter
    {
        return new Chapter(title: $title);
    }
}
