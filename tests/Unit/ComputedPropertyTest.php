<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Caption;
use Test\TinyBlocks\Mapper\Models\Rectangle;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;

final class ComputedPropertyTest extends TestCase
{
    public function testToArrayWhenHooksChangeTheStoredValuesThenTheirValuesAreWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a caption whose hooks give null for its credit and capitals for its headline */
        $caption = new Caption();

        /** @When the caption is written */
        $array = $mapper->toArray(source: $caption);

        /** @Then the values are the ones that the hooks give */
        self::assertSame(['credit' => null, 'headline' => 'FINAL'], $array);
    }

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

    public function testToArrayWhenOmittingNullsAndAHookGivesNullThenThePropertyIsLeftOut(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a caption whose hook gives null for its credit */
        $caption = new Caption();

        /** @When the caption is written without nulls */
        $array = $mapper->toArray(source: $caption, configuration: Configuration::default()->omittingNulls());

        /** @Then only the headline is written */
        self::assertSame(['headline' => 'FINAL'], $array);
    }
}
