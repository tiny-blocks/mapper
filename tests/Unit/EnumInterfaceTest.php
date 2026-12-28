<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Coded;
use Test\TinyBlocks\Mapper\Models\Enrollment;
use Test\TinyBlocks\Mapper\Models\Membership;
use Test\TinyBlocks\Mapper\Models\Tier;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;

final class EnumInterfaceTest extends TestCase
{
    public function testToArrayWhenPropertyIsAnEnumInterfaceThenTheValueIsWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an object that holds only a case through an interface is written */
        $array = $mapper->toArray(source: new Membership(tier: Tier::GOLD));

        /** @Then the value of the case is written */
        self::assertSame(['gold'], $array);
    }

    public function testToObjectWhenPropertyIsAnEnumInterfaceThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the interface is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'No case matches "gold" on enum %s.';
        $this->expectExceptionMessage(sprintf($template, Coded::class));

        /** @When an enrollment is hydrated without a mapping for the interface */
        $mapper->toObject(type: Enrollment::class, source: ['member' => 'ada', 'tier' => 'gold']);
    }

    public function testToObjectAndToArrayWhenCodecOfTheInterfaceIsRegisteredThenTheCaseIsKept(): void
    {
        /** @Given a mapper with a Codec for the interface */
        $mapper = Mapper::create()->withMapping(type: Coded::class, mapping: Codec::from(
            decode: Tier::from(...),
            encode: static fn(Coded $tier): int|string => $tier->value
        ));

        /** @When the written form of an enrollment is read */
        $enrollment = $mapper->toObject(
            type: Enrollment::class,
            source: $mapper->toArray(source: new Enrollment(member: 'ada', tier: Tier::SILVER))
        );

        /** @Then the case is the same */
        self::assertSame(Tier::SILVER, $enrollment->tier);
    }
}
