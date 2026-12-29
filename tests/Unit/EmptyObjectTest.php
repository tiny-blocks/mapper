<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use ArrayObject;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Test\TinyBlocks\Mapper\Models\Address;
use Test\TinyBlocks\Mapper\Models\Amenities;
use Test\TinyBlocks\Mapper\Models\Guest;
use Test\TinyBlocks\Mapper\Models\Parcel;
use Test\TinyBlocks\Mapper\Models\PaymentMethod;
use Test\TinyBlocks\Mapper\Models\Pix;
use Test\TinyBlocks\Mapper\Models\Refunds;
use Test\TinyBlocks\Mapper\Models\SearchTerms;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\JsonColumn;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;
use TinyBlocks\Mapper\Structured;
use TinyBlocks\Mapper\Subtype;

final class EmptyObjectTest extends TestCase
{
    public function testToArrayWhenTheSourceIsAnEmptyObjectThenTheArrayIsEmpty(): void
    {
        /** @Given a configuration that preserves empty objects */
        $configuration = Configuration::default()->preservingEmptyObjects();

        /** @When an object without fields is written as an array */
        $array = Mapper::create()->toArray(source: new stdClass(), configuration: $configuration);

        /** @Then the array is empty */
        self::assertSame([], $array);
    }

    #[DataProvider('topLevelSourcesDataProvider')]
    public function testToJsonWhenTheSourceIsEmptyThenOnlyAnObjectIsWrittenAsOne(
        Mapper $mapper,
        object $source,
        string $expected
    ): void {
        /** @Given a configuration that preserves empty objects */
        $configuration = Configuration::default()->omittingNulls()->preservingEmptyObjects();

        /** @When the source is written as JSON */
        $json = $mapper->toJson(source: $source, configuration: $configuration);

        /** @Then an object without fields is an object, and an empty collection is a list */
        self::assertSame($expected, $json);
    }

    public function testToJsonWhenAMappingGivesAnArrayObjectThenItIsWrittenInAList(): void
    {
        /** @Given a mapping that gives an ArrayObject of its own */
        $mapping = new class implements Mapping {
            public function read(mixed $source, MappingContext $context): object
            {
                return new stdClass();
            }

            public function write(object $subject, MappingContext $context): ArrayObject
            {
                return new ArrayObject(array: ['name' => 'Ada']);
            }
        };

        /** @And a guest */
        $guest = new Guest(name: 'Ada', tags: [], amenities: new Amenities(view: null, pillow: null));

        /** @When the guest is written as JSON without a configuration */
        $json = Mapper::create()->withMapping(type: Guest::class, mapping: $mapping)->toJson(source: $guest);

        /** @Then it is the only element of a list, as any value that is not an array */
        self::assertSame('[{"name":"Ada"}]', $json);
    }

    public function testToObjectWhenEmptyObjectsWerePreservedThenTheArrayIsReadBack(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a graph with an object that has no fields */
        $source = (object) ['name' => 'Ada', 'settings' => new stdClass()];

        /** @When it is written as an array that preserves empty objects and read back */
        $rebuilt = $mapper->toObject(type: stdClass::class, source: $mapper->toArray(
            source: $source,
            configuration: Configuration::default()->preservingEmptyObjects()
        ));

        /** @Then the JSON of the rebuilt graph is the one of the original */
        self::assertSame(json_encode($source), json_encode($rebuilt));
    }

    public function testToArrayWhenACaseHasNoFieldsThenItIsAnArrayWithItsDiscriminator(): void
    {
        /** @Given a mapper that knows the types of a payment method */
        $mapper = Mapper::create()->withMapping(
            type: PaymentMethod::class,
            mapping: Subtype::by(field: 'type', types: [Pix::class])
        );

        /** @When an object that holds a method with every field omitted is written */
        $array = $mapper->toArray(
            source: (object) ['method' => Pix::pending()],
            configuration: Configuration::default()->omitting('payerId')->preservingEmptyObjects()
        );

        /** @Then the method is an array with its discriminator */
        self::assertSame(['method' => ['type' => 'pix']], $array);
    }

    public function testToJsonWhenAMappableHasNoConfigurationThenAnEmptyArrayIsWritten(): void
    {
        /** @Given a class that writes itself and has nothing to write */
        $terms = new SearchTerms(words: []);

        /** @When it is written as JSON without a configuration */
        $json = $terms->toJson();

        /** @Then the form is an empty list */
        self::assertSame('[]', $json);
    }

    public function testToJsonWhenEmptyObjectsAreNotPreservedThenTheyAreWrittenAsLists(): void
    {
        /** @Given a guest whose amenities have no field to write */
        $guest = new Guest(name: 'Ada', tags: [], amenities: new Amenities(view: null, pillow: null));

        /** @When the guest is written as JSON without the nulls */
        $json = Mapper::create()->toJson(source: $guest, configuration: Configuration::default()->omittingNulls());

        /** @Then the object and the list have the same form */
        self::assertSame('{"name":"Ada","tags":[],"amenities":[]}', $json);
    }

    public function testToArrayWhenAJsonColumnHoldsAnEmptyObjectThenItsDocumentIsAnObject(): void
    {
        /** @Given a mapper with a JSON column for the address */
        $mapper = Mapper::create()->withMapping(
            type: Parcel::class,
            mapping: Layout::from(paths: ['address' => new JsonColumn(column: 'address')])
        );

        /** @When a parcel whose address has every field omitted is written as a row */
        $row = $mapper->toArray(
            source: new Parcel(id: 1, address: new Address(city: 'Paris', street: 'Rivoli')),
            configuration: Configuration::default()->omitting('city', 'street')->preservingEmptyObjects()
        );

        /** @Then the column holds an empty JSON object */
        self::assertSame(['id' => 1, 'address' => '{}'], $row);
    }

    public function testToArrayWhenANestedObjectIsEmptyThenItsPlaceHoldsAnEmptyArrayObject(): void
    {
        /** @Given a guest whose amenities have no field to write */
        $guest = new Guest(name: 'Ada', tags: [], amenities: new Amenities(view: null, pillow: null));

        /** @When the guest is written as an array that preserves empty objects */
        $array = Mapper::create()->toArray(
            source: $guest,
            configuration: Configuration::default()->omittingNulls()->preservingEmptyObjects()
        );

        /** @Then the place of the amenities holds an object that JSON writes as one */
        self::assertEquals(['name' => 'Ada', 'tags' => [], 'amenities' => new ArrayObject()], $array);
    }

    public function testToJsonWhenAMappingSpreadsAnEmptyObjectThenTheOtherFieldsAreWritten(): void
    {
        /** @Given a mapping that spreads the written form of the amenities of a guest */
        $mapping = new class implements Mapping {
            public function read(mixed $source, MappingContext $context): object
            {
                return new stdClass();
            }

            public function write(object $subject, MappingContext $context): array
            {
                $spread = static fn(iterable $amenities): array => ['name' => 'Ada', ...$amenities];

                return $spread($context->write(value: new Amenities(view: null, pillow: null)));
            }
        };

        /** @And a guest without amenities */
        $guest = new Guest(name: 'Ada', tags: [], amenities: new Amenities(view: null, pillow: null));

        /** @When the guest is written as JSON that preserves empty objects */
        $json = Mapper::create()->withMapping(type: Guest::class, mapping: $mapping)->toJson(
            source: $guest,
            configuration: Configuration::default()->omittingNulls()->preservingEmptyObjects()
        );

        /** @Then the amenities add no field */
        self::assertSame('{"name":"Ada"}', $json);
    }

    #[DataProvider('mappableSourcesDataProvider')]
    public function testToJsonWhenAMappableIsEmptyThenOnlyAnObjectWithoutFieldsIsWrittenAsOne(
        string $expected,
        Amenities|SearchTerms $source,
        Configuration $configuration
    ): void {
        /** @Given a class that writes itself */
        $mappable = $source;

        /** @When it is written as JSON */
        $json = $mappable->toJson(configuration: $configuration);

        /** @Then the form follows what the class has to write */
        self::assertSame($expected, $json);
    }

    public static function mappableSourcesDataProvider(): array
    {
        $omitting = Configuration::default()->omittingNulls();
        $empty = new Amenities(view: null, pillow: null);

        return [
            'Every field omitted'         => [
                'expected'      => '{}',
                'source'        => $empty,
                'configuration' => $omitting->preservingEmptyObjects()
            ],
            'Empty object not preserved'  => [
                'expected'      => '[]',
                'source'        => $empty,
                'configuration' => $omitting
            ],
            'Array of its own, empty'     => [
                'expected'      => '[]',
                'source'        => new SearchTerms(words: []),
                'configuration' => $omitting->preservingEmptyObjects()
            ],
            'Array of its own, with text' => [
                'expected'      => '["php"]',
                'source'        => new SearchTerms(words: ['php']),
                'configuration' => $omitting->preservingEmptyObjects()
            ]
        ];
    }

    public static function topLevelSourcesDataProvider(): array
    {
        $empty = new Amenities(view: null, pillow: null);

        return [
            'Date'                      => [
                'mapper'   => Mapper::create(),
                'source'   => new DateTimeImmutable('2026-01-01T10:00:00+00:00'),
                'expected' => '["2026-01-01T10:00:00+00:00"]'
            ],
            'Object of one list'        => [
                'mapper'   => Mapper::create(),
                'source'   => new SearchTerms(words: ['php']),
                'expected' => '["php"]'
            ],
            'Nested object'             => [
                'mapper'   => Mapper::create(),
                'source'   => new Guest(name: 'Ada', tags: [], amenities: $empty),
                'expected' => '{"name":"Ada","tags":[],"amenities":{}}'
            ],
            'Object of a layout'        => [
                'mapper'   => Mapper::create()->withMapping(
                    type: Amenities::class,
                    mapping: Layout::from(paths: [])
                ),
                'source'   => $empty,
                'expected' => '{}'
            ],
            'Class without fields'      => [
                'mapper'   => Mapper::create(),
                'source'   => new stdClass(),
                'expected' => '{}'
            ],
            'Structured object'         => [
                'mapper'   => Mapper::create()->withMapping(
                    type: Amenities::class,
                    mapping: Structured::create()
                ),
                'source'   => $empty,
                'expected' => '{}'
            ],
            'Object with every null'    => [
                'mapper'   => Mapper::create(),
                'source'   => $empty,
                'expected' => '{}'
            ],
            'Collection of no elements' => [
                'mapper'   => Mapper::create(),
                'source'   => Refunds::createFrom(elements: []),
                'expected' => '[]'
            ]
        ];
    }
}
