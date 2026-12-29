<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use DateTimeImmutable;
use DateTimeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Appointment;
use Test\TinyBlocks\Mapper\Models\Checkpoint;
use Test\TinyBlocks\Mapper\Models\Deadline;
use Test\TinyBlocks\Mapper\Models\Milestone;
use Test\TinyBlocks\Mapper\Models\Moment;
use Test\TinyBlocks\Mapper\Models\Season;
use Test\TinyBlocks\Mapper\Models\Timeline;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;

final class DateReadingTest extends TestCase
{
    #[DataProvider('unusualDatesDataProvider')]
    public function testToObjectWhenDateIsAnUnusualTextThenItIsRead(
        string $text,
        string $format,
        string $expected
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a moment is hydrated with the text */
        $moment = $mapper->toObject(type: Moment::class, source: ['at' => $text]);

        /** @Then the date is the one that the text names */
        self::assertSame($expected, $moment->at->format($format));
    }

    #[DataProvider('dateClassesDataProvider')]
    public function testToObjectWhenDateHasItsOwnClassThenTheClassIsBuilt(string $property, string $expected): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a timeline is hydrated with the text */
        $timeline = $mapper->toObject(type: Timeline::class, source: [$property => '2024-01-01T00:00:00+00:00']);

        /** @Then the date has the declared class */
        self::assertSame($expected, get_debug_type($timeline->{$property}));
    }

    public function testToObjectWhenCodecIsOfAnotherDateClassThenItIsNotUsed(): void
    {
        /** @Given a mapper with a Codec for DateTimeImmutable */
        $mapper = Mapper::create()->withMapping(type: DateTimeImmutable::class, mapping: Codec::from(
            decode: static fn(string $day): mixed => date_create_immutable_from_format('!d/m/Y', $day),
            encode: static fn(DateTimeInterface $date): string => $date->format('d/m/Y')
        ));

        /** @When the property of a mutable date is hydrated */
        $timeline = $mapper->toObject(type: Timeline::class, source: ['checkpoint' => '02/01/2024']);

        /** @Then the text is read by the rules of PHP */
        self::assertSame('2024-02-01', $timeline->checkpoint->format('Y-m-d'));
    }

    #[DataProvider('undatedTextsDataProvider')]
    public function testToObjectWhenTextNamesNoDateThenUnmappableSourceIsRaised(string $text, string $message): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing the text is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When a moment is hydrated with the text */
        $mapper->toObject(type: Moment::class, source: ['at' => $text]);
    }

    public function testToObjectWhenDateClassIsAbstractThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "season" of %s: Cannot map the source to %s: it gave DateTimeImmutable';
        $this->expectExceptionMessage(sprintf($template, Timeline::class, Season::class));

        /** @When a timeline is hydrated with a text for an abstract date */
        $mapper->toObject(type: Timeline::class, source: ['season' => '2024-01-01']);
    }

    public function testToObjectWhenCodecOfTheDateIsRegisteredThenAnInterfaceReadsItsText(): void
    {
        /** @Given a mapper with a Codec for DateTimeImmutable */
        $mapper = Mapper::create()->withMapping(type: DateTimeImmutable::class, mapping: Codec::from(
            decode: static fn(string $day): mixed => date_create_immutable_from_format('!d/m/Y', $day),
            encode: static fn(DateTimeInterface $date): string => $date->format('d/m/Y')
        ));

        /** @When the property of an interface is hydrated from the text of the Codec */
        $appointment = $mapper->toObject(type: Appointment::class, source: ['title' => 'x', 'startAt' => '02/01/2024']);

        /** @Then the day and the month are not swapped */
        self::assertSame('2024-01-02', $appointment->startAt->format('Y-m-d'));
    }

    public function testToObjectWhenDateIsAnInterfaceOfTheUserThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "deadline" of %s: Cannot map the source to %s: it gave DateTimeImmutable';
        $this->expectExceptionMessage(sprintf($template, Timeline::class, Deadline::class));

        /** @When a timeline is hydrated with a text for an interface */
        $mapper->toObject(type: Timeline::class, source: ['deadline' => '2024-01-01']);
    }

    public function testToObjectWhenCodecOfTheDateRefusesTheTextThenAnInterfaceReadsItAsADate(): void
    {
        /** @Given a mapper with a Codec for DateTimeImmutable */
        $mapper = Mapper::create()->withMapping(type: DateTimeImmutable::class, mapping: Codec::from(
            decode: static fn(string $day): mixed => date_create_immutable_from_format('!d/m/Y', $day),
            encode: static fn(DateTimeInterface $date): string => $date->format('d/m/Y')
        ));

        /** @When the property of an interface is hydrated from an ISO 8601 text */
        $appointment = $mapper->toObject(type: Appointment::class, source: ['title' => 'x', 'startAt' => '2024-01-02']);

        /** @Then the date is read */
        self::assertSame('2024-01-02', $appointment->startAt->format('Y-m-d'));
    }

    public static function dateClassesDataProvider(): array
    {
        return [
            'Mutable'   => ['property' => 'checkpoint', 'expected' => Checkpoint::class],
            'Immutable' => ['property' => 'milestone', 'expected' => Milestone::class]
        ];
    }

    public static function undatedTextsDataProvider(): array
    {
        return [
            'Letter'         => [
                'text'    => 'a',
                'message' => 'Cannot build DateTimeImmutable from "a": it has no date and no time.'
            ],
            'Offset'         => [
                'text'    => '-0',
                'message' => 'Cannot build DateTimeImmutable from "-0": it has no date and no time.'
            ],
            'Time zone'      => [
                'text'    => 'Europe/Paris',
                'message' => 'Cannot build DateTimeImmutable from "Europe/Paris": it has no date and no time.'
            ],
            'Punctuation'    => [
                'text'    => '...',
                'message' => 'Cannot build DateTimeImmutable from "...": it has no date and no time.'
            ],
            'Milliseconds'   => [
                'text'    => '1746504441000',
                'message' => 'Cannot build DateTimeImmutable from "1746504441000": Unexpected character.'
            ],
            'Date and noise' => [
                'text'    => "2024-01-01\n?",
                'message' => 'Cannot build DateTimeImmutable from "2024-01-01\n?": Unexpected character.'
            ]
        ];
    }

    public static function unusualDatesDataProvider(): array
    {
        return [
            'Timestamp of ten digits'  => [
                'text'     => '1746504441',
                'format'   => DATE_ATOM,
                'expected' => '2025-05-06T04:07:21+00:00'
            ],
            'Timestamp of nine digits' => [
                'text'     => '123456789',
                'format'   => DATE_ATOM,
                'expected' => '1973-11-29T21:33:09+00:00'
            ],
            'Timestamp with a sign'    => [
                'text'     => '@86400',
                'format'   => DATE_ATOM,
                'expected' => '1970-01-02T00:00:00+00:00'
            ],
            'Compact date'             => ['text' => '20240115', 'format' => 'Y-m-d', 'expected' => '2024-01-15'],
            'Year'                     => ['text' => '1987', 'format' => 'Y', 'expected' => '1987'],
            'Month'                    => ['text' => 'January 2024', 'format' => 'Y-m', 'expected' => '2024-01'],
            'Day without a year'       => ['text' => '15 March', 'format' => 'm-d', 'expected' => '03-15'],
            'Time'                     => ['text' => '12:30', 'format' => 'H:i', 'expected' => '12:30'],
            'Current moment'           => ['text' => 'NOW UTC', 'format' => 'e', 'expected' => 'UTC'],
            'Relative moment'          => [
                'text'     => '+0 day',
                'format'   => 'P',
                'expected' => new DateTimeImmutable()->format('P')
            ]
        ];
    }
}
