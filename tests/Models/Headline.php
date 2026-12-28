<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Headline
{
    public function __construct(public string $slug, public string $title)
    {
    }

    public static function of(string $title): Headline
    {
        return new Headline(slug: strtolower($title), title: $title);
    }
}
