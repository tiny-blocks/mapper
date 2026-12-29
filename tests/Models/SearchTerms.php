<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mappable;
use TinyBlocks\Mapper\MappableBehavior;

final readonly class SearchTerms implements Mappable
{
    use MappableBehavior;

    public function __construct(public array $words)
    {
    }

    public function toArray(?Configuration $configuration = null): array
    {
        return $this->words;
    }
}
