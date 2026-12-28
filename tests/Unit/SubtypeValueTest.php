<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\FlatTariff;
use Test\TinyBlocks\Mapper\Models\MileageTariff;
use Test\TinyBlocks\Mapper\Models\Point;
use Test\TinyBlocks\Mapper\Models\Tariff;
use TinyBlocks\Mapper\Exceptions\InvalidSubtypeCase;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Subtype;

final class SubtypeValueTest extends TestCase
{
    #[DataProvider('valuesDataProvider')]
    public function testToObjectWhenValuesAreChosenThenTheirClassIsBuilt(int|string $value, object $expected): void
    {
        /** @Given a mapper whose Subtype has values that do not follow the names of the classes */
        $mapper = Mapper::create()->withMapping(type: Tariff::class, mapping: Subtype::from(
            cases: ['flat' => FlatTariff::class, 'fixed' => FlatTariff::class, '2' => MileageTariff::class],
            field: 'type',
            default: null
        ));

        /** @When a source with one of the values is read */
        $tariff = $mapper->toObject(type: Tariff::class, source: ['type' => $value, 'cents' => 5, 'distance' => 9]);

        /** @Then the class of the value is built */
        self::assertEquals($expected, $tariff);
    }

    public function testToObjectWhenNoValueMatchesThenTheDefaultIsReturned(): void
    {
        /** @Given a mapper whose Subtype has a default */
        $mapper = Mapper::create()->withMapping(type: Tariff::class, mapping: Subtype::from(
            cases: ['flat' => FlatTariff::class],
            field: 'type',
            default: static fn(): FlatTariff => new FlatTariff(cents: 1)
        ));

        /** @When a source with another value is read */
        $tariff = $mapper->toObject(type: Tariff::class, source: ['type' => 'mileage']);

        /** @Then the object of the default is returned */
        self::assertEquals(new FlatTariff(cents: 1), $tariff);
    }

    public function testToArrayWhenTwoValuesNameOneClassThenTheFirstIsWritten(): void
    {
        /** @Given a mapper whose Subtype has two values for one class */
        $mapper = Mapper::create()->withMapping(type: Tariff::class, mapping: Subtype::from(
            cases: ['flat' => FlatTariff::class, 'fixed' => FlatTariff::class],
            field: 'type',
            default: null
        ));

        /** @When a tariff is written */
        $written = $mapper->toArray(source: new FlatTariff(cents: 5));

        /** @Then the field has the first value */
        self::assertSame(['cents' => 5, 'type' => 'flat'], $written);
    }

    public function testWithMappingWhenAChosenClassIsNotASubtypeThenInvalidSubtypeCaseIsRaised(): void
    {
        /** @Given a Subtype with a class of another family */
        $mapping = Subtype::from(cases: ['point' => Point::class], field: 'type', default: null);

        /** @Then an exception naming the value is raised */
        $this->expectException(InvalidSubtypeCase::class);
        $this->expectExceptionMessage('Subtype case "point" maps ');

        /** @When it is registered for Tariff */
        Mapper::create()->withMapping(type: Tariff::class, mapping: $mapping);
    }

    public static function valuesDataProvider(): array
    {
        $flat = new FlatTariff(cents: 5);
        $mileage = new MileageTariff(cents: 5, distance: 9);

        return [
            'the first value of a class'    => ['flat', $flat],
            'the second value of a class'   => ['fixed', $flat],
            'a whole number'                => [2, $mileage],
            'the text of the whole number'  => ['2', $mileage]
        ];
    }
}
