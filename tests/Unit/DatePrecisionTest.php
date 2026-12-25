<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Moment;
use Test\TinyBlocks\Mapper\Models\Profile;
use Test\TinyBlocks\Mapper\Models\Severity;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;

final class DatePrecisionTest extends TestCase
{
    public function testToArrayWhenPreservingMicrosecondsThenTheyAreWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Moment is serialized preserving microseconds */
        $array = $mapper->toArray(
            source: new Moment(at: new DateTimeImmutable('2026-01-01T10:00:00.123456+00:00')),
            configuration: Configuration::default()->preservingMicroseconds()
        );

        /** @Then the date keeps its microseconds */
        self::assertSame(['2026-01-01T10:00:00.123456+00:00'], $array);
    }

    public function testToArrayWhenMicrosecondsComposeWithOtherOptionsThenAllAreHonored(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a configuration that names every option */
        $configuration = Configuration::default()
            ->preservingMicroseconds()
            ->omitting('name')
            ->omittingNulls()
            ->discardingKeys();

        /** @When a Profile is serialized */
        $array = $mapper->toArray(
            source: new Profile(
                name: 'Alice',
                title: null,
                severity: Severity::LOW,
                createdAt: new DateTimeImmutable('2026-01-01T10:00:00.000001+00:00')
            ),
            configuration: $configuration
        );

        /** @Then the date keeps its microseconds and the omitted fields are absent */
        self::assertSame(['severity' => 'LOW', 'createdAt' => '2026-01-01T10:00:00.000001+00:00'], $array);
    }

    public function testToArrayWhenPrecisionIsNotConfiguredThenDatesAreWrittenInSeconds(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Moment with microseconds is serialized */
        $array = $mapper->toArray(source: new Moment(at: new DateTimeImmutable('2026-01-01T10:00:00.123456+00:00')));

        /** @Then the date is written in seconds */
        self::assertSame(['2026-01-01T10:00:00+00:00'], $array);
    }
}
