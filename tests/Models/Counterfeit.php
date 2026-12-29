<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;
use TinyBlocks\Mapper\Mappable;
use TinyBlocks\Mapper\MappableBehavior;

#[Factory(method: 'of')]
final readonly class Counterfeit implements Mappable
{
    use MappableBehavior;

    public function __construct(public string $serial)
    {
    }

    public static function of(string $serial): Title
    {
        return new Title(title: $serial);
    }
}
