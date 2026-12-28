<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Currency;
use Test\TinyBlocks\Mapper\Models\Ferry;
use Test\TinyBlocks\Mapper\Models\Fine;
use Test\TinyBlocks\Mapper\Models\Itinerary;
use Test\TinyBlocks\Mapper\Models\Manifest;
use Test\TinyBlocks\Mapper\Models\Nickname;
use Test\TinyBlocks\Mapper\Models\Pin;
use Test\TinyBlocks\Mapper\Models\Point;
use Test\TinyBlocks\Mapper\Models\Reservation;
use Test\TinyBlocks\Mapper\Models\Settlement;
use Test\TinyBlocks\Mapper\Models\Toll;
use Test\TinyBlocks\Mapper\Models\Voucher;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\SnakeCase;

final class LayoutFactoryTest extends TestCase
{
    public function testToObjectWhenFactoryNamesNoPropertyThenItReceivesTheWholeGraph(): void
    {
        /** @Given a mapper that builds Itinerary through a factory that takes a row */
        $mapper = Mapper::create()->withMapping(
            type: Itinerary::class,
            mapping: Layout::from(paths: ['origin' => 'from_city'], factory: 'fromRow')
        );

        /** @When a row is read */
        $itinerary = $mapper->toObject(type: Itinerary::class, source: ['from_city' => 'Rome', 'target' => 'Oslo']);

        /** @Then the factory received every value */
        self::assertSame(['Rome', 'Oslo'], [$itinerary->origin, $itinerary->target]);
    }

    public function testToPropertiesWhenNestedTypeHasALayoutThenItsColumnsAreReadOnce(): void
    {
        /** @Given a mapper with a Layout on a nested type that renames a column */
        $mapper = Mapper::create()->withMapping(
            type: Point::class,
            mapping: Layout::from(paths: ['latitude' => 'lat'])
        );

        /** @When the properties of the outer type are read from a row */
        $properties = $mapper->toProperties(
            type: Pin::class,
            paths: [],
            source: ['pointLatitude' => 1, 'pointLongitude' => 2]
        );

        /** @Then the nested object holds the values of its columns */
        self::assertEquals(['point' => new Point(latitude: 1, longitude: 2)], $properties);
    }

    public function testToObjectWhenAbsentColumnHasNoDefaultThenTheFactoryReceivesNull(): void
    {
        /** @Given a mapper that builds Nickname from a row through its factory */
        $mapper = Mapper::create()->withMapping(
            type: Nickname::class,
            mapping: Layout::from(paths: [], factory: 'of')
        );

        /** @When an empty row is read */
        $nickname = $mapper->toObject(type: Nickname::class, source: []);

        /** @Then the factory received null */
        self::assertNull($nickname->value);
    }

    #[DataProvider('rowsDataProvider')]
    public function testToObjectWhenAColumnIsAbsentThenTheDefaultOfItsParameterIsApplied(
        array $row,
        int $seats,
        ?string $note
    ): void {
        /** @Given a mapper that builds Reservation from a row through its factory */
        $mapper = Mapper::create()->withMapping(
            type: Reservation::class,
            mapping: Layout::from(paths: ['note' => 'remark'], factory: 'of')
        );

        /** @When a row is read */
        $reservation = $mapper->toObject(type: Reservation::class, source: $row);

        /** @Then an absent column has the default, and a null stays null */
        self::assertSame([$seats, $note], [$reservation->seats, $reservation->note]);
    }

    #[DataProvider('graphsDataProvider')]
    public function testToObjectWhenParameterCouldTakeTheGraphThenItReceivesTheWholeGraph(
        array $row,
        string $factory,
        object $expected
    ): void {
        /** @Given a mapper that builds a type from a row through a factory with the name of a property */
        $mapper = Mapper::create()->withMapping(
            type: $expected::class,
            mapping: Layout::from(paths: [], factory: $factory)
        );

        /** @When a row is read */
        $object = $mapper->toObject(type: $expected::class, source: $row);

        /** @Then the factory received every value */
        self::assertEquals($expected, $object);
    }

    public function testToObjectWhenNamingIsSnakeCaseThenTheParameterReceivesTheValueOfItsProperty(): void
    {
        /** @Given a mapper with a naming strategy that builds Ferry through a factory of one of its properties */
        $mapper = Mapper::create()
            ->withNaming(namingStrategy: SnakeCase::create())
            ->withMapping(type: Ferry::class, mapping: Layout::from(paths: [], factory: 'of'));

        /** @When a row is read */
        $ferry = $mapper->toObject(type: Ferry::class, source: ['decks' => 3, 'home_port' => 'Oslo']);

        /** @Then the factory received the value of that property */
        self::assertSame('Oslo', $ferry->homePort);
    }

    #[DataProvider('namedValuesDataProvider')]
    public function testToObjectWhenParameterCannotTakeTheGraphThenItReceivesTheValueOfItsProperty(
        array $row,
        string $factory,
        object $expected
    ): void {
        /** @Given a mapper that builds a type from a row through a factory with the name of a property */
        $mapper = Mapper::create()->withMapping(
            type: $expected::class,
            mapping: Layout::from(paths: [], factory: $factory)
        );

        /** @When a row is read */
        $object = $mapper->toObject(type: $expected::class, source: $row);

        /** @Then the factory received the value of that property */
        self::assertEquals($expected, $object);
    }

    public function testToObjectWhenColumnOfAParameterWithDefaultIsRequiredThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper that rejects missing keys and builds Reservation through its factory */
        $mapper = Mapper::create()
            ->withMapping(type: Reservation::class, mapping: Layout::from(paths: [], factory: 'of'))
            ->rejectingMissingKeys();

        /** @Then an exception naming the column is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Missing source key "seats"');

        /** @When a row without the column is read */
        $mapper->toObject(type: Reservation::class, source: ['room' => 'blue', 'note' => 'none']);
    }

    public static function rowsDataProvider(): array
    {
        return [
            'both columns are absent' => [['room' => 'blue'], 2, 'none'],
            'one column is null'      => [['room' => 'blue', 'remark' => null], 2, null],
            'both columns are given'  => [['room' => 'blue', 'seats' => 7, 'remark' => 'late'], 7, 'late']
        ];
    }

    public static function graphsDataProvider(): array
    {
        $manifest = Manifest::fromRow(data: ['data' => 'coal', 'weight' => 5]);
        $toll = Toll::of(amount: new Amount(amount: 7, currency: Currency::USD));

        return [
            'An array parameter'                      => [
                'row'      => ['data' => 'coal', 'weight' => 5],
                'factory'  => 'fromRow',
                'expected' => $manifest
            ],
            'A mixed parameter'                       => [
                'row'      => ['data' => 'coal', 'weight' => 5],
                'factory'  => 'fromMixed',
                'expected' => $manifest
            ],
            'A union with an array'                  => [
                'row'      => ['data' => 'coal', 'weight' => 5],
                'factory'  => 'fromAny',
                'expected' => $manifest
            ],
            'An iterable parameter'                   => [
                'row'      => ['data' => 'coal', 'weight' => 5],
                'factory'  => 'fromIterable',
                'expected' => $manifest
            ],
            'An array for the only and scalar column' => [
                'row'      => ['code' => 'v-1'],
                'factory'  => 'fromRow',
                'expected' => Voucher::fromRow(code: ['code' => 'v-1'])
            ],
            'An object that holds the same columns'   => [
                'row'      => ['road' => 'none', 'amount' => 7, 'currency' => 'USD'],
                'factory'  => 'of',
                'expected' => $toll
            ]
        ];
    }

    public static function namedValuesDataProvider(): array
    {
        $amount = new Amount(amount: 7, currency: Currency::USD);

        return [
            'A text parameter'                             => [
                'row'      => ['data' => 'coal', 'weight' => 5],
                'factory'  => 'of',
                'expected' => Manifest::of(data: 'coal')
            ],
            'A mixed parameter for the only property'      => [
                'row'      => ['code' => 'v-1'],
                'factory'  => 'fromAny',
                'expected' => Voucher::fromAny(code: 'v-1')
            ],
            'An array parameter for the only property'     => [
                'row'      => ['amountAmount' => 7, 'amountCurrency' => 'USD'],
                'factory'  => 'fromRow',
                'expected' => Settlement::of(amount: $amount)
            ],
            'An object that has a property with its name'  => [
                'row'      => ['amountAmount' => 7, 'amountCurrency' => 'USD', 'reason' => 'late'],
                'factory'  => 'of',
                'expected' => Fine::of(amount: $amount)
            ],
            'An object that is the only property and more' => [
                'row'      => ['amountAmount' => 7, 'amountCurrency' => 'USD'],
                'factory'  => 'of',
                'expected' => Settlement::of(amount: $amount)
            ]
        ];
    }
}
