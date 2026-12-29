<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\ElementType;

#[ElementType(Amount::class)]
readonly class Chargebacks extends Refunds
{
}
