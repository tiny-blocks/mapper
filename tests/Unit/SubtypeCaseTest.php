<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use ArrayIterator;
use DomainException;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Bicycle;
use Test\TinyBlocks\Mapper\Models\Flare;
use Test\TinyBlocks\Mapper\Models\FlatTariff;
use Test\TinyBlocks\Mapper\Models\MileageTariff;
use Test\TinyBlocks\Mapper\Models\Quote;
use Test\TinyBlocks\Mapper\Models\Rideable;
use Test\TinyBlocks\Mapper\Models\Signal;
use Test\TinyBlocks\Mapper\Models\Tandem;
use Test\TinyBlocks\Mapper\Models\Tariff;
use Test\TinyBlocks\Mapper\Models\Truck;
use Test\TinyBlocks\Mapper\Models\Vehicle;
use TinyBlocks\Mapper\Exceptions\InvalidSubtypeCase;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;
use TinyBlocks\Mapper\Structured;
use TinyBlocks\Mapper\Subtype;

final class SubtypeCaseTest extends TestCase
{
    #[DataProvider('sourcesDataProvider')]
    public function testToObjectWhenCaseIsReadDirectlyThenItIsBuilt(mixed $source, object $expected): void
    {
        /** @Given a strict mapper with a Subtype on Tariff and a factory on its cases */
        $mapper = Mapper::create()
            ->withMapping(type: Tariff::class, mapping: Subtype::by(field: 'type', types: [
                FlatTariff::class,
                MileageTariff::class
            ]))
            ->withMapping(type: FlatTariff::class, mapping: FactoryMethod::using(method: 'of'))
            ->withMapping(type: MileageTariff::class, mapping: FactoryMethod::using(method: 'of'))
            ->rejectingUnknownKeys();

        /** @When the case is read as its own class */
        $tariff = $mapper->toObject(type: $expected::class, source: $source);

        /** @Then the case is built, with its discriminator or without it */
        self::assertEquals($expected, $tariff);
    }

    public function testToObjectWhenCaseHasAFactoryMethodThenItsRuleRuns(): void
    {
        /** @Given a mapper with a Subtype on Tariff and a factory on one of its cases */
        $mapper = Mapper::create()
            ->withMapping(type: Tariff::class, mapping: Subtype::by(field: 'type', types: [FlatTariff::class]))
            ->withMapping(type: FlatTariff::class, mapping: FactoryMethod::using(method: 'of'));

        /** @Then the exception of the factory is raised */
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('A tariff must be positive.');

        /** @When a source that breaks the rule is read through the parent */
        $mapper->toObject(type: Tariff::class, source: ['type' => 'flat_tariff', 'cents' => -5]);
    }

    public function testByWhenATypeDoesNotExistThenThrowsInvalidSubtypeCase(): void
    {
        /** @Given a name that is not the one of a class */
        $type = 'Missing\\Tariff';

        /** @Then an exception that names it is raised */
        $this->expectException(InvalidSubtypeCase::class);
        $this->expectExceptionMessage('Subtype Missing\\Tariff does not exist.');

        /** @When deriving the cases from it */
        Subtype::by(field: 'type', types: [$type]);
    }

    #[DataProvider('rulesDataProvider')]
    public function testToArrayWhenCaseHasARuleThenTheDiscriminatorIsWritten(Mapping $rule): void
    {
        /** @Given a mapper with a Subtype on Tariff and a rule on one of its cases */
        $mapper = Mapper::create()
            ->withMapping(type: FlatTariff::class, mapping: $rule)
            ->withMapping(type: Tariff::class, mapping: Subtype::by(field: 'type', types: [FlatTariff::class]));

        /** @When a tariff is written */
        $written = $mapper->toArray(source: new FlatTariff(cents: 5));

        /** @Then the array names its case */
        self::assertSame(['cents' => 5, 'type' => 'flat_tariff'], $written);
    }

    public function testToObjectAndToArrayWhenTheRootIsItsOwnCaseThenRoundTripIsLossless(): void
    {
        /** @Given a mapper whose Subtype lists the class it is registered for */
        $mapper = Mapper::create()->withMapping(
            type: Vehicle::class,
            mapping: Subtype::by(field: 'kind', types: [Vehicle::class, Truck::class])
        );

        /** @And a vehicle */
        $original = new Vehicle(plate: 'abc');

        /** @When it is written and read back */
        $rebuilt = $mapper->toObject(type: Vehicle::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt vehicle equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectWhenCaseDeclaresTheDiscriminatorThenItsFactoryReceivesIt(): void
    {
        /** @Given a mapper with a Subtype on Signal, whose case declares the field, and a factory on the case */
        $mapper = Mapper::create()
            ->withMapping(type: Signal::class, mapping: Subtype::by(field: 'type', types: [Flare::class]))
            ->withMapping(type: Flare::class, mapping: FactoryMethod::using(method: 'of'));

        /** @When a signal is read through the parent */
        $signal = $mapper->toObject(type: Signal::class, source: ['type' => 'flare', 'color' => 'red']);

        /** @Then the factory received the value of the field */
        self::assertEquals(Flare::of(type: 'flare', color: 'red'), $signal);
    }

    public function testToObjectAndToArrayWhenAMappingWrapsASubtypeThenRoundTripIsLossless(): void
    {
        /** @Given a mapping that wraps a Subtype to write a JSON text */
        $mapping = new class (Subtype::by(field: 'type', types: [FlatTariff::class])) implements Mapping {
            public function __construct(private readonly Mapping $subtype)
            {
            }

            public function read(mixed $source, MappingContext $context): object
            {
                return $this->subtype->read(json_decode($source, true), $context);
            }

            public function write(object $subject, MappingContext $context): mixed
            {
                return json_encode($this->subtype->write($subject, $context));
            }
        };

        /** @And a mapper that uses it for Tariff */
        $mapper = Mapper::create()->withMapping(type: Tariff::class, mapping: $mapping);

        /** @And a quote that holds a tariff */
        $original = new Quote(code: 'q-1', tariff: new FlatTariff(cents: 5));

        /** @When the quote is written and read back */
        $rebuilt = $mapper->toObject(type: Quote::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt quote equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToArrayWhenAChildOfACaseIsWrittenThenTheDiscriminatorIsTheOneOfTheCase(): void
    {
        /** @Given a mapper with a rule on a case that is registered before the Subtype of its parent */
        $mapper = Mapper::create()
            ->withMapping(type: Bicycle::class, mapping: Structured::create())
            ->withMapping(type: Rideable::class, mapping: Subtype::by(field: 'kind', types: [Bicycle::class]));

        /** @When a child of the case that is not listed is written */
        $written = $mapper->toArray(source: new Tandem(gears: 3, seats: 2));

        /** @Then the array names the listed case */
        self::assertSame(['seats' => 2, 'gears' => 3, 'kind' => 'bicycle'], $written);
    }

    public static function rulesDataProvider(): array
    {
        return [
            'Structured'    => [Structured::create()],
            'FactoryMethod' => [FactoryMethod::using(method: 'of')]
        ];
    }

    public static function sourcesDataProvider(): array
    {
        $flat = new FlatTariff(cents: 5);
        $mileage = new MileageTariff(cents: 5, distance: 9);
        $entries = ['cents' => 5, 'distance' => 9];
        $generate = static fn(): Generator => yield from $entries;

        return [
            'its value alone'                    => ['5', $flat],
            'an array with the discriminator'    => [['cents' => 5, 'type' => 'flat_tariff'], $flat],
            'an iterable'                        => [new ArrayIterator($entries), $mileage],
            'a generator'                        => [$generate(), $mileage],
            'an array without the discriminator' => [$entries, $mileage],
            'a JSON text with the discriminator' => [
                '{"cents":5,"distance":9,"type":"mileage_tariff"}',
                $mileage
            ]
        ];
    }
}
