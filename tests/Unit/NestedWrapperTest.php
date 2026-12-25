<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Building;
use Test\TinyBlocks\Mapper\Models\Consent;
use Test\TinyBlocks\Mapper\Models\Elevator;
use Test\TinyBlocks\Mapper\Models\Floor;
use Test\TinyBlocks\Mapper\Models\Newsletter;
use TinyBlocks\Mapper\Mapper;

final class NestedWrapperTest extends TestCase
{
    public function testToArrayWhenWrapperHoldsAWrapperThenItsInnermostScalarIsWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a building whose properties are wrappers of wrappers */
        $building = new Building(
            elevator: new Elevator(floor: new Floor(number: 3)),
            newsletter: new Newsletter(consent: new Consent(granted: true))
        );

        /** @When the building is serialized */
        $array = $mapper->toArray(source: $building);

        /** @Then each property is the innermost scalar */
        self::assertSame(['elevator' => 3, 'newsletter' => true], $array);
    }

    public function testToObjectWhenWrapperHoldsAWrapperThenItIsBuiltFromItsInnermostScalar(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a building is hydrated from scalars */
        $building = $mapper->toObject(type: Building::class, source: ['elevator' => '3', 'newsletter' => 'no']);

        /** @Then every wrapper is rebuilt around its scalar */
        self::assertEquals(
            new Building(
                elevator: new Elevator(floor: new Floor(number: 3)),
                newsletter: new Newsletter(consent: new Consent(granted: false))
            ),
            $building
        );
    }
}
