<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Rectangle;
use TinyBlocks\Mapper\Mapper;

final class ComputedPropertyTest extends TestCase
{
    public function testToObjectAndToArrayWhenPropertyIsComputedThenRoundTripIsLossless(): void
    {
        /** @Given a strict mapper */
        $mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

        /** @And a rectangle whose unit is computed */
        $original = new Rectangle(width: 2, height: 3);

        /** @When the rectangle is serialized */
        $array = $mapper->toArray(source: $original);

        /** @And rebuilt from that output */
        $rebuilt = $mapper->toObject(type: Rectangle::class, source: $array);

        /** @Then the computed unit is written */
        self::assertSame(['unit' => 'cm', 'width' => 2, 'height' => 3], $array);

        /** @And the rebuilt rectangle equals the original */
        self::assertEquals($original, $rebuilt);
    }
}
