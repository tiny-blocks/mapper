<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Tender;
use Test\TinyBlocks\Mapper\Models\Timestamp;
use Test\TinyBlocks\Mapper\Models\Voyage;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;

final class ConfigurableScalarTest extends TestCase
{
    public function testToArrayWhenPreservingMicrosecondsThenTheScalarKeepsThem(): void
    {
        /** @Given a timestamp with microseconds */
        $timestamp = Timestamp::fromText(text: '2026-02-17T10:30:00.123456+00:00');

        /** @When the timestamp is serialized preserving microseconds */
        $array = Mapper::create()->toArray(
            source: $timestamp,
            configuration: Configuration::default()->preservingMicroseconds()
        );

        /** @Then the scalar keeps the microseconds */
        self::assertSame(['2026-02-17T10:30:00.123456+00:00'], $array);
    }

    public function testToArrayWhenCodecIsRegisteredThenTheCodecKeepsItsOwnFormat(): void
    {
        /** @Given a mapper with a codec for a timestamp */
        $mapper = Mapper::create()->withMapping(type: Timestamp::class, mapping: Codec::from(
            decode: static fn(string $text): Timestamp => Timestamp::fromText(text: $text),
            encode: static fn(Timestamp $timestamp): string => $timestamp->toText()
        ));

        /** @When a timestamp is serialized preserving microseconds */
        $array = $mapper->toArray(
            source: Timestamp::fromText(text: '2026-02-17T10:30:00.123456+00:00'),
            configuration: Configuration::default()->preservingMicroseconds()
        );

        /** @Then the timestamp is written by the codec */
        self::assertSame(['2026-02-17T10:30:00+00:00'], $array);
    }

    public function testToArrayWhenTypeIsNotConfigurableThenTheEncodeMethodIsUsed(): void
    {
        /** @Given a tender that knows nothing about the configuration */
        $tender = Mapper::create()->toObject(type: Tender::class, source: '10 BRL');

        /** @When the tender is serialized preserving microseconds */
        $array = Mapper::create()->toArray(
            source: $tender,
            configuration: Configuration::default()->preservingMicroseconds()
        );

        /** @Then the tender is written as its encode method writes it */
        self::assertSame(['10 BRL'], $array);
    }

    public function testToArrayWhenLayoutPreservesMicrosecondsThenTheColumnsKeepThem(): void
    {
        /** @Given a mapper that writes a voyage as a row */
        $mapper = Mapper::create()->withMapping(
            type: Voyage::class,
            mapping: Layout::from(paths: ['departsAt' => 'departs_at'])
        );

        /** @When a voyage is serialized preserving microseconds */
        $row = $mapper->toArray(
            source: Voyage::between(
                departsAt: Timestamp::fromText(text: '2026-02-17T10:30:00.123456+00:00'),
                arrivesAt: Timestamp::fromText(text: '2026-02-17T10:30:00.654321+00:00')
            ),
            configuration: Configuration::default()->preservingMicroseconds()
        );

        /** @Then every column keeps the microseconds */
        self::assertSame(
            ['arrivesAt' => '2026-02-17T10:30:00.654321+00:00', 'departs_at' => '2026-02-17T10:30:00.123456+00:00'],
            $row
        );
    }

    public function testToArrayWhenPrecisionIsNotConfiguredThenTheEncodeMethodIsUsed(): void
    {
        /** @Given a voyage whose moments have microseconds */
        $voyage = Voyage::between(
            departsAt: Timestamp::fromText(text: '2026-02-17T10:30:00.123456+00:00'),
            arrivesAt: Timestamp::fromText(text: '2026-02-18T10:30:00.654321+00:00')
        );

        /** @When the voyage is serialized with the default configuration */
        $array = Mapper::create()->toArray(source: $voyage);

        /** @Then both moments are written as their encode method writes them */
        self::assertSame(
            ['arrivesAt' => '2026-02-18T10:30:00+00:00', 'departsAt' => '2026-02-17T10:30:00+00:00'],
            $array
        );
    }

    public function testToObjectWhenBothMomentsAreInOneSecondThenThePreservedJsonIsReadBack(): void
    {
        /** @Given a voyage that starts and ends within one second */
        $voyage = Voyage::between(
            departsAt: Timestamp::fromText(text: '2026-02-17T10:30:00.123456+00:00'),
            arrivesAt: Timestamp::fromText(text: '2026-02-17T10:30:00.654321+00:00')
        );

        /** @When the voyage is written preserving microseconds and read back */
        $restored = Mapper::create()->toObject(type: Voyage::class, source: Mapper::create()->toJson(
            source: $voyage,
            configuration: Configuration::default()->preservingMicroseconds()
        ));

        /** @Then the voyage is the same */
        self::assertEquals($voyage, $restored);
    }
}
