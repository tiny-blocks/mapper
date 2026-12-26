<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Alarm;
use Test\TinyBlocks\Mapper\Models\Campaign;
use Test\TinyBlocks\Mapper\Models\Discount;
use Test\TinyBlocks\Mapper\Models\Discounts;
use Test\TinyBlocks\Mapper\Models\Roster;
use Test\TinyBlocks\Mapper\Models\Sensor;
use Test\TinyBlocks\Mapper\Models\Shift;
use Test\TinyBlocks\Mapper\Models\Turnstile;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\SnakeCase;
use TinyBlocks\Mapper\Structured;

final class DeclaredFactoryTest extends TestCase
{
    public function testToObjectWhenFactoryRefusesTheValuesThenItsExceptionIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then the exception of the factory is raised */
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('A shift must end after its start.');

        /** @When a shift that ends before its start is read */
        $mapper->toObject(type: Shift::class, source: ['startAt' => 17, 'endAt' => 9]);
    }

    public function testToObjectWhenLayoutFlattensTheTypeThenItsFactoryStillBuildsIt(): void
    {
        /** @Given a mapper with a Layout on Roster */
        $mapper = Mapper::create()->withMapping(type: Roster::class, mapping: Layout::from(paths: []));

        /** @And a row whose shift ends before its start */
        $row = ['name' => 'night', 'shiftStartAt' => 17, 'shiftEndAt' => 9];

        /** @Then the exception of the factory is raised */
        $this->expectException(DomainException::class);

        /** @When a roster is read from the row */
        $mapper->toObject(type: Roster::class, source: $row);
    }

    public function testToObjectWhenFactoryHasNoParameterThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the factory is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Factory "closed" has no parameter to receive the source key "entries".');

        /** @When a turnstile is read from a value that its factory cannot take */
        $mapper->toObject(type: Turnstile::class, source: ['entries' => 7]);
    }

    #[DataProvider('writtenObjectsDataProvider')]
    public function testToObjectAndToArrayWhenFactoryIsDeclaredThenRoundTripIsLossless(object $original): void
    {
        /** @Given a strict mapper */
        $mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

        /** @And an object whose type declares its factory */
        $source = $mapper->toArray(source: $original);

        /** @When the form it is written as is read back */
        $rebuilt = $mapper->toObject(type: $original::class, source: $source);

        /** @Then the rebuilt object equals the original */
        self::assertEquals($original, $rebuilt);
    }

    #[DataProvider('incompleteSourcesDataProvider')]
    public function testToObjectWhenKeyOfAParameterIsAbsentThenUnmappableSourceIsRaised(
        string $type,
        array $source,
        string $message
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the missing key is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When the type is read from an incomplete source */
        $mapper->toObject(type: $type, source: $source);
    }

    public function testToObjectWhenMappingIsRegisteredThenItWinsOverTheDeclaredFactory(): void
    {
        /** @Given a mapper with a Codec for the type */
        $mapper = Mapper::create()->withMapping(type: Shift::class, mapping: Codec::from(
            decode: static fn(string $hour): Shift => Shift::between(startAt: (int) $hour),
            encode: static fn(Shift $shift): string => (string) $shift->startAt
        ));

        /** @When a roster is read with the scalar form of the shift */
        $roster = $mapper->toObject(type: Roster::class, source: ['name' => 'day', 'shift' => '9']);

        /** @Then the codec built the shift */
        self::assertEquals(new Roster(name: 'day', shift: Shift::between(startAt: 9)), $roster);
    }

    #[DataProvider('discountSourcesDataProvider')]
    public function testToObjectWhenTypeHasASinglePropertyThenTheNameOfTheParameterIsFree(array $source): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a discount is read by the name of its property or from the value alone */
        $discount = $mapper->toObject(type: Discount::class, source: $source);

        /** @Then the value reaches the factory */
        self::assertEquals(Discount::ofPercent(percent: 15), $discount);
    }

    public function testToObjectWhenStrictMapperReadsAnUnknownKeyThenUnexpectedKeyIsRaised(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @Then an exception naming the unknown key is raised */
        $this->expectException(UnexpectedKey::class);
        $this->expectExceptionMessage('Unknown source key "extra"');

        /** @When a shift is read with an unknown key */
        $mapper->toObject(type: Shift::class, source: ['startAt' => 9, 'endAt' => 17, 'extra' => 1]);
    }

    public function testToObjectWhenStructuredIsRegisteredThenTheFactoryStillBuildsTheType(): void
    {
        /** @Given a mapper that keeps the object shape of a discount */
        $mapper = Mapper::create()->withMapping(type: Discount::class, mapping: Structured::create());

        /** @Then the exception of the factory is raised */
        $this->expectException(DomainException::class);

        /** @When a discount above the price is read */
        $mapper->toObject(type: Discount::class, source: ['value' => 101]);
    }

    public function testToObjectWhenVariadicFactoryReceivesAnIterableThenEachElementIsRead(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When discounts are read by the name of their property from an iterable */
        $discounts = $mapper->toObject(type: Discounts::class, source: [
            'discounts' => Discounts::from(Discount::ofPercent(percent: 5), Discount::ofPercent(percent: 15))
        ]);

        /** @Then every element is kept in order */
        self::assertSame([5, 15], Mapper::create()->toArray(source: $discounts));
    }

    public function testToObjectWhenKeyOfAParameterWithDefaultIsAbsentThenTheDefaultIsApplied(): void
    {
        /** @Given a mapper with snake_case naming */
        $mapper = Mapper::create()->withNaming(namingStrategy: SnakeCase::create());

        /** @When a shift is read without its end */
        $shift = $mapper->toObject(type: Shift::class, source: ['start_at' => 9]);

        /** @Then the end holds the default of the factory */
        self::assertEquals(Shift::between(startAt: 9), $shift);
    }

    #[DataProvider('unfitRowsDataProvider')]
    public function testToPropertiesWhenValueDoesNotFitTheFactoryThenUnmappableSourceIsRaised(
        string $type,
        array $row,
        string $message
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When the row is read */
        $mapper->toProperties(type: $type, paths: [], source: $row);
    }

    #[DataProvider('invalidElementsDataProvider')]
    public function testToObjectWhenVariadicFactoryReceivesOtherThanAListThenUnmappableSourceIsRaised(
        mixed $discounts,
        string $message
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing the value is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When a campaign is read with it */
        $mapper->toObject(type: Campaign::class, source: ['discounts' => $discounts]);
    }

    public static function unfitRowsDataProvider(): array
    {
        $template = 'Cannot map property "%s" of %s: Cannot map the source to %s: ';

        return [
            'Value of another type'   => [
                Roster::class,
                ['shiftStartAt' => 'nine', 'shiftEndAt' => 17],
                sprintf($template, 'shift', Roster::class, Shift::class)
            ],
            'Value outside the range' => [
                Sensor::class,
                ['alarm' => 9],
                sprintf($template, 'alarm', Sensor::class, Alarm::class)
            ]
        ];
    }

    public static function writtenObjectsDataProvider(): array
    {
        $discounts = Discounts::from(Discount::ofPercent(percent: 5), Discount::ofPercent(percent: 15));

        return [
            'Many properties'          => [Shift::between(startAt: 9, endAt: 17)],
            'Single property'          => [Discount::ofPercent(percent: 15)],
            'Traversable'              => [$discounts],
            'Empty traversable'        => [Discounts::from()],
            'Traversable of one value' => [Discounts::from(Discount::ofPercent(percent: 5))],
            'Nested traversable'       => [new Campaign(discounts: $discounts)],
            'Nested object'            => [new Roster(name: 'day', shift: Shift::between(startAt: 9, endAt: 17))]
        ];
    }

    public static function discountSourcesDataProvider(): array
    {
        return [
            'Value alone'          => [[15]],
            'Text alone'           => [['15']],
            'Name of the property' => [['value' => '15']]
        ];
    }

    public static function invalidElementsDataProvider(): array
    {
        return [
            'Scalar'          => [
                5,
                'Factory parameter "discounts" is variadic and requires a list, got int.'
            ],
            'Map'             => [
                ['first' => 5],
                'Factory parameter "discounts" is variadic and requires a list, got array.'
            ],
            'Element refused' => [
                [5, 'half'],
                'Cannot map factory parameter "discounts": '
            ]
        ];
    }

    public static function incompleteSourcesDataProvider(): array
    {
        return [
            'Many properties' => [
                Shift::class,
                ['endAt' => 17],
                'Factory parameter "startAt" has no source key "startAt".'
            ],
            'Single property' => [
                Discount::class,
                [],
                'Factory parameter "percent" has no source key "value".'
            ]
        ];
    }
}
