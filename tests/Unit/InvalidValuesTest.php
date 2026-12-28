<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use DomainException;
use Error;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionException;
use RuntimeException;
use Test\TinyBlocks\Mapper\Models\Credential;
use Test\TinyBlocks\Mapper\Models\Cruise;
use Test\TinyBlocks\Mapper\Models\Discount;
use Test\TinyBlocks\Mapper\Models\Employee;
use Test\TinyBlocks\Mapper\Models\FlatTariff;
use Test\TinyBlocks\Mapper\Models\PaymentMethod;
use Test\TinyBlocks\Mapper\Models\Pix;
use Test\TinyBlocks\Mapper\Models\Shift;
use Test\TinyBlocks\Mapper\Models\Sku;
use Test\TinyBlocks\Mapper\Models\Timestamp;
use Test\TinyBlocks\Mapper\Models\Voyage;
use Test\TinyBlocks\Mapper\Models\Voyages;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\ForeignMappingContext;
use TinyBlocks\Mapper\Exceptions\RecursiveLayout;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Identity;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;
use TinyBlocks\Mapper\NamingStrategy;
use TinyBlocks\Mapper\SnakeCase;
use TinyBlocks\Mapper\Structured;
use TinyBlocks\Mapper\Subtype;

final class InvalidValuesTest extends TestCase
{
    #[DataProvider('refusedValuesDataProvider')]
    public function testToObjectWhenValueIsRefusedThenThePlaceIsNamed(
        string $type,
        Mapper $mapper,
        mixed $source,
        string $message
    ): void {
        /** @Given a mapper that rejects invalid values */
        $strict = $mapper->rejectingInvalidValues();

        /** @Then an exception with the place and the reason is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When an object is hydrated from a value that its own rule refuses */
        $strict->toObject(type: $type, source: $source);
    }

    public function testToPropertiesWhenValueIsRefusedThenThePlaceIsNamed(): void
    {
        /** @Given a mapper that rejects invalid values */
        $mapper = Mapper::create()->rejectingInvalidValues();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "departsAt" of %s: Cannot map the source to %s: A timestamp must have a time.';
        $this->expectExceptionMessage(sprintf($template, Voyage::class, Timestamp::class));

        /** @When the row of a voyage has a day without a time */
        $mapper->toProperties(type: Voyage::class, paths: [], source: ['departsAt' => '2026-02-17']);
    }

    public function testToObjectWhenConsumerRaisesAnErrorThenItIsUnchanged(): void
    {
        /** @Given a mapper with a codec that has a mistake of its developer */
        $mapper = Mapper::create()->rejectingInvalidValues()->withMapping(type: Sku::class, mapping: Codec::from(
            decode: static fn(string $code): object => throw new Error('Call to undefined method.'),
            encode: static fn(Sku $sku): string => ''
        ));

        /** @Then the error is raised as it is */
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Call to undefined method.');

        /** @When a sku is hydrated */
        $mapper->toObject(type: Sku::class, source: ['a-1']);
    }

    public function testToObjectWhenSourceHasUnknownKeyThenItIsStillIgnored(): void
    {
        /** @Given a mapper that rejects only invalid values */
        $mapper = Mapper::create()->rejectingInvalidValues();

        /** @When a valid shift is hydrated with a key that it does not have */
        $shift = $mapper->toObject(type: Shift::class, source: ['startAt' => 9, 'endAt' => 17, 'admin' => true]);

        /** @Then the shift is built */
        self::assertEquals(Shift::between(startAt: 9, endAt: 17), $shift);
    }

    #[DataProvider('refusedValuesDataProvider')]
    public function testToObjectWhenNotConfiguredThenTheExceptionIsUnchanged(
        string $type,
        Mapper $mapper,
        mixed $source,
        string $message
    ): void {
        /** @Given a copy of the mapper that rejects invalid values */
        $mapper->rejectingInvalidValues();

        /** @Then the exception of the rule is raised */
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(substr($message, (strrpos($message, ': ') + 2)));

        /** @When an object is hydrated by the original mapper from a value that its own rule refuses */
        $mapper->toObject(type: $type, source: $source);
    }

    public function testToObjectWhenExceptionHasNoMessageThenItsClassIsTheReason(): void
    {
        /** @Given a mapper with a codec whose exception has no message */
        $mapper = Mapper::create()->rejectingInvalidValues()->withMapping(type: Sku::class, mapping: Codec::from(
            decode: static fn(string $code): object => throw new DomainException(),
            encode: static fn(Sku $sku): string => ''
        ));

        /** @Then an exception with the name of the class is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map the source to %s: DomainException';
        $this->expectExceptionMessage(sprintf($template, Sku::class));

        /** @When a sku is hydrated */
        $mapper->toObject(type: Sku::class, source: ['a-1']);
    }

    public function testToObjectWhenValueIsRefusedThenTheOriginalExceptionIsKept(): void
    {
        /** @Given a mapper that rejects invalid values */
        $mapper = Mapper::create()->rejectingInvalidValues();

        /** @When a shift that ends before its start is hydrated */
        try {
            $mapper->toObject(type: Shift::class, source: ['startAt' => 17, 'endAt' => 9]);
            self::fail('UnmappableSource was expected.');
        } catch (UnmappableSource $failure) {
            /** @Then the exception of the factory is the previous one */
            self::assertInstanceOf(DomainException::class, $failure->getPrevious());
        }
    }

    public function testToObjectWhenSourceCannotBeIteratedThenItsExceptionIsUnchanged(): void
    {
        /** @Given a mapper that rejects invalid values */
        $mapper = Mapper::create()->rejectingInvalidValues();

        /** @And a source that loses its connection */
        $source = (static function (): Generator {
            yield 'startAt' => 9;

            throw new RuntimeException('The connection was lost.');
        })();

        /** @Then the exception of the source is raised as it is */
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/^The connection was lost\.$/');

        /** @When a shift is hydrated */
        $mapper->toObject(type: Shift::class, source: $source);
    }

    public function testToObjectWhenFactoryDoesNotExistThenReflectionExceptionIsRaised(): void
    {
        /** @Given a mapper that rejects invalid values, with a factory that does not exist */
        $mapper = Mapper::create()
            ->rejectingInvalidValues()
            ->withMapping(type: Discount::class, mapping: FactoryMethod::using(method: 'missing'));

        /** @Then the mistake of the configuration is raised as it is */
        $this->expectException(ReflectionException::class);

        /** @When a discount is hydrated */
        $mapper->toObject(type: Discount::class, source: ['value' => 10]);
    }

    public function testToObjectWhenCustomMappingReadsARefusedValueThenItIsReportedOnce(): void
    {
        /** @Given a mapping that reads a timestamp through its context */
        $mapping = new class () implements Mapping {
            public function read(mixed $source, MappingContext $context): object
            {
                return $context->read(Timestamp::class, $source);
            }

            public function write(object $subject, MappingContext $context): mixed
            {
                return null;
            }
        };

        /** @And a mapper with that mapping that rejects invalid values */
        $mapper = Mapper::create()->rejectingInvalidValues()->withMapping(type: Sku::class, mapping: $mapping);

        /** @Then an exception that starts with the inner place is raised */
        $this->expectException(UnmappableSource::class);
        $template = '/^Cannot map the source to %s: A timestamp must have a time\.$/';
        $this->expectExceptionMessageMatches(sprintf($template, preg_quote(Timestamp::class)));

        /** @When a sku is hydrated from a day without a time */
        $mapper->toObject(type: Sku::class, source: ['2026-02-17']);
    }

    public function testToObjectWhenLayoutLeadsBackToItsTypeThenRecursiveLayoutIsRaised(): void
    {
        /** @Given a mapper that rejects invalid values, with a layout without the column of the recursive property */
        $mapper = Mapper::create()
            ->rejectingInvalidValues()
            ->withMapping(type: Employee::class, mapping: Layout::from(paths: []));

        /** @Then the mistake of the configuration is raised as it is */
        $this->expectException(RecursiveLayout::class);

        /** @When an employee is hydrated */
        $mapper->toObject(type: Employee::class, source: ['name' => 'Alice']);
    }

    public function testToObjectWhenMapperIsFurtherConfiguredThenInvalidValuesAreStillRejected(): void
    {
        /** @Given a mapper that rejects invalid values before every other option */
        $mapper = Mapper::create()
            ->rejectingInvalidValues()
            ->withNaming(namingStrategy: SnakeCase::create())
            ->withMapping(type: Voyage::class, mapping: Structured::create())
            ->rejectingMissingKeys()
            ->rejectingUnknownKeys();

        /** @Then an exception with the place and the reason is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('A shift must end after its start.');

        /** @When a shift that ends before its start is hydrated */
        $mapper->toObject(type: Shift::class, source: ['start_at' => 17, 'end_at' => 9]);
    }

    public function testToObjectWhenMappingDelegatesWithAForeignContextThenForeignMappingContextIsRaised(): void
    {
        /** @Given a mapping that gives a context of its own to another mapping */
        $mapping = new class () implements Mapping {
            public function read(mixed $source, MappingContext $context): object
            {
                $foreign = new class () implements MappingContext {
                    public function read(string $type, mixed $source): object
                    {
                        throw new DomainException('Unreachable.');
                    }

                    public function write(mixed $value): mixed
                    {
                        return $value;
                    }

                    public function naming(): NamingStrategy
                    {
                        return Identity::create();
                    }
                };

                return Structured::create()->read($source, $foreign);
            }

            public function write(object $subject, MappingContext $context): mixed
            {
                return null;
            }
        };

        /** @And a mapper with that mapping that rejects invalid values */
        $mapper = Mapper::create()->rejectingInvalidValues()->withMapping(type: Sku::class, mapping: $mapping);

        /** @Then the mistake of the mapping is raised as it is */
        $this->expectException(ForeignMappingContext::class);

        /** @When a sku is hydrated */
        $mapper->toObject(type: Sku::class, source: ['a-1']);
    }

    public static function refusedValuesDataProvider(): array
    {
        $mapper = Mapper::create();
        $place = 'Cannot map the source to %s: %s';
        $property = 'Cannot map property "%s" of %s: %s';
        $element = 'Cannot map element "1" of %s: Cannot map factory parameter "arrivesAt": %s';
        $voyage = ['departsAt' => '2026-02-17T10:00:00Z', 'arrivesAt' => '2026-02-18T10:00:00Z'];

        return [
            'Codec'                        => [
                'type'    => Sku::class,
                'mapper'  => $mapper->withMapping(type: Sku::class, mapping: Codec::from(
                    decode: static fn(string $code): object => throw new DomainException('A sku has a dash.'),
                    encode: static fn(Sku $sku): string => ''
                )),
                'source'  => 'a1',
                'message' => sprintf($place, Sku::class, 'A sku has a dash.')
            ],
            'Factory of the class'         => [
                'type'    => Shift::class,
                'mapper'  => $mapper,
                'source'  => ['startAt' => 17, 'endAt' => 9],
                'message' => sprintf($place, Shift::class, 'A shift must end after its start.')
            ],
            'Decode method of the class'   => [
                'type'    => Timestamp::class,
                'mapper'  => $mapper,
                'source'  => '2026-02-17',
                'message' => sprintf($place, Timestamp::class, 'A timestamp must have a time.')
            ],
            'Registered factory'           => [
                'type'    => FlatTariff::class,
                'mapper'  => $mapper->withMapping(
                    type: FlatTariff::class,
                    mapping: FactoryMethod::using(method: 'of')
                ),
                'source'  => ['cents' => 0],
                'message' => sprintf($place, FlatTariff::class, 'A tariff must be positive.')
            ],
            'Factory of a layout'          => [
                'type'    => FlatTariff::class,
                'mapper'  => $mapper->withMapping(
                    type: FlatTariff::class,
                    mapping: Layout::from(paths: ['cents' => 'price'], factory: 'of')
                ),
                'source'  => ['price' => 0],
                'message' => sprintf($place, FlatTariff::class, 'A tariff must be positive.')
            ],
            'Default of a subtype'         => [
                'type'    => PaymentMethod::class,
                'mapper'  => $mapper->withMapping(type: PaymentMethod::class, mapping: Subtype::by(
                    field: 'type',
                    types: [Pix::class],
                    default: static fn(): object => throw new DomainException('The method is not accepted.')
                )),
                'source'  => ['type' => 'cash'],
                'message' => sprintf($place, PaymentMethod::class, 'The method is not accepted.')
            ],
            'Set hook of a property'       => [
                'type'    => Credential::class,
                'mapper'  => $mapper,
                'source'  => ['password' => ''],
                'message' => sprintf(
                    $property,
                    'password',
                    Credential::class,
                    'A password cannot be empty.'
                )
            ],
            'Collection without elements'  => [
                'type'    => Voyages::class,
                'mapper'  => $mapper,
                'source'  => [],
                'message' => sprintf($place, Voyages::class, 'At least one voyage must be planned.')
            ],
            'Element of a nested property' => [
                'type'    => Cruise::class,
                'mapper'  => $mapper,
                'source'  => ['ship' => 'Aurora', 'voyages' => [$voyage, [...$voyage, 'arrivesAt' => '2026-02-19']]],
                'message' => sprintf(
                    $property,
                    'voyages',
                    Cruise::class,
                    sprintf(
                        $element,
                        Voyages::class,
                        sprintf($place, Timestamp::class, 'A timestamp must have a time.')
                    )
                )
            ]
        ];
    }
}
