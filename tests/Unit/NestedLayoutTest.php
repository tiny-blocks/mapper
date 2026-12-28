<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Excursion;
use Test\TinyBlocks\Mapper\Models\Expedition;
use Test\TinyBlocks\Mapper\Models\Journey;
use Test\TinyBlocks\Mapper\Models\Outing;
use Test\TinyBlocks\Mapper\Models\Point;
use Test\TinyBlocks\Mapper\Models\Program;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;
use TinyBlocks\Mapper\Structured;
use TinyBlocks\Mapper\Subtype;

final class NestedLayoutTest extends TestCase
{
    public function testToArrayWhenTheFactoryOfALayoutDoesNotExistThenTheRowIsWritten(): void
    {
        /** @Given a mapper that only writes, with a Layout below another one whose factory does not exist */
        $mapper = Mapper::create()
            ->withMapping(type: Point::class, mapping: Layout::from(paths: ['latitude' => 'lat']))
            ->withMapping(type: Excursion::class, mapping: Layout::from(paths: [], factory: 'absent'));

        /** @When an excursion is written */
        $row = $mapper->toArray(
            source: Excursion::starting(name: 'north', point: new Point(latitude: 1, longitude: 2))
        );

        /** @Then the row has its columns */
        self::assertSame(['name' => 'north', 'pointLatitude' => 1, 'pointLongitude' => 2], $row);
    }

    public function testToObjectWhenLayoutNamesAnotherFactoryThenTheDeclaredOneIsNotUsed(): void
    {
        /** @Given a mapper with a Layout on Point */
        $mapper = Mapper::create()
            ->withMapping(type: Point::class, mapping: Layout::from(paths: ['latitude' => 'lat']))
            ->withMapping(type: Excursion::class, mapping: Layout::from(paths: [], factory: 'starting'));

        /** @When an excursion is read through a factory that takes the object, and not the array of the declared one */
        $excursion = $mapper->toObject(
            type: Excursion::class,
            source: ['name' => 'north', 'pointLatitude' => 1, 'pointLongitude' => 2]
        );

        /** @Then the point is built by its own type */
        self::assertEquals(new Point(latitude: 1, longitude: 2), $excursion->point);
    }

    public function testToPropertiesWhenDeclaredFactoryTakesAnArrayThenTheNestedLayoutIsRead(): void
    {
        /** @Given a mapper with a Layout on Point */
        $mapper = Mapper::create()->withMapping(
            type: Point::class,
            mapping: Layout::from(paths: ['latitude' => 'lat'])
        );

        /** @When the properties of an excursion are read from a row */
        $properties = $mapper->toProperties(
            type: Excursion::class,
            paths: [],
            source: ['pointLatitude' => 1, 'pointLongitude' => 2]
        );

        /** @Then the point is built by its own type */
        self::assertEquals(['point' => new Point(latitude: 1, longitude: 2)], $properties);
    }

    #[DataProvider('rulesDataProvider')]
    public function testToObjectWhenRuleBelowALayoutReadsANestedLayoutThenItReceivesPlainValues(Mapper $mapper): void
    {
        /** @Given a mapper with a Layout on Point and on Expedition, and a rule on the Journey between them */
        $row = ['number' => 1, 'journeyName' => 'north', 'journeyPointLatitude' => 1, 'journeyPointLongitude' => 2];

        /** @When an expedition is read from its row */
        $expedition = $mapper->toObject(type: Expedition::class, source: $row);

        /** @Then the rule built the journey from the columns */
        self::assertEquals(
            new Expedition(
                number: 1,
                journey: new Journey(name: 'north', point: new Point(latitude: 1, longitude: 2))
            ),
            $expedition
        );
    }

    #[DataProvider('factoriesDataProvider')]
    public function testToObjectWhenFactoryOfALayoutReadsANestedLayoutThenItsParameterTypeIsKept(string $factory): void
    {
        /** @Given a mapper with a Layout on Point, and one on Journey that has a factory */
        $mapper = Mapper::create()
            ->withMapping(type: Point::class, mapping: Layout::from(paths: ['latitude' => 'lat']))
            ->withMapping(type: Journey::class, mapping: Layout::from(paths: [], factory: $factory));

        /** @When a journey is read from its row */
        $journey = $mapper->toObject(
            type: Journey::class,
            source: ['name' => 'north', 'pointLatitude' => 1, 'pointLongitude' => 2]
        );

        /** @Then the factory received the point in the type that it declares */
        self::assertEquals(new Journey(name: 'north', point: new Point(latitude: 1, longitude: 2)), $journey);
    }

    public function testToObjectWhenDeclaredFactoryBelowALayoutTakesAnArrayThenItReceivesPlainValues(): void
    {
        /** @Given a mapper with a Layout on Point and on Program */
        $mapper = Mapper::create()
            ->withMapping(type: Point::class, mapping: Layout::from(paths: ['latitude' => 'lat']))
            ->withMapping(type: Program::class, mapping: Layout::from(paths: []));

        /** @And a row whose excursion has a factory that takes the point as an array */
        $row = [
            'title'                   => 'summer',
            'excursionName'           => 'north',
            'excursionPointLatitude'  => 1,
            'excursionPointLongitude' => 2
        ];

        /** @When a program is read from the row */
        $program = $mapper->toObject(type: Program::class, source: $row);

        /** @Then the factory built the excursion from the columns */
        self::assertEquals(
            new Program(
                title: 'summer',
                excursion: Excursion::of(name: 'north', point: ['latitude' => 1, 'longitude' => 2])
            ),
            $program
        );
    }

    public static function rulesDataProvider(): array
    {
        $mapper = Mapper::create()
            ->withMapping(type: Point::class, mapping: Layout::from(paths: ['latitude' => 'lat']))
            ->withMapping(type: Expedition::class, mapping: Layout::from(paths: []));
        $custom = new class () implements Mapping {
            public function read(mixed $source, MappingContext $context): object
            {
                return Journey::fromRow(row: $source);
            }

            public function write(object $subject, MappingContext $context): mixed
            {
                return $context->write(value: $subject);
            }
        };

        return [
            'No rule'                                => ['mapper' => $mapper],
            'A mapping of the consumer'              => [
                'mapper' => $mapper->withMapping(type: Journey::class, mapping: $custom)
            ],
            'A Structured'                           => [
                'mapper' => $mapper->withMapping(type: Journey::class, mapping: Structured::create())
            ],
            'A Layout'                               => [
                'mapper' => $mapper->withMapping(type: Journey::class, mapping: Layout::from(paths: []))
            ],
            'A Layout with a factory of a row'       => [
                'mapper' => $mapper->withMapping(
                    type: Journey::class,
                    mapping: Layout::from(paths: [], factory: 'fromRow')
                )
            ],
            'A factory that takes the object'        => [
                'mapper' => $mapper->withMapping(type: Journey::class, mapping: FactoryMethod::using(method: 'of'))
            ],
            'A factory that takes a row'             => [
                'mapper' => $mapper->withMapping(
                    type: Journey::class,
                    mapping: FactoryMethod::using(method: 'fromRow')
                )
            ],
            'A factory that takes an array'          => [
                'mapper' => $mapper->withMapping(
                    type: Journey::class,
                    mapping: FactoryMethod::using(method: 'fromParts')
                )
            ],
            'A factory that takes another object'    => [
                'mapper' => $mapper->withMapping(
                    type: Journey::class,
                    mapping: FactoryMethod::using(method: 'fromCoordinates')
                )
            ],
            'A Subtype of the class itself'          => [
                'mapper' => $mapper->withMapping(
                    type: Journey::class,
                    mapping: Subtype::from(cases: ['north' => Journey::class], field: 'name', default: null)
                )
            ],
            'A factory of a case that takes a row'   => [
                'mapper' => $mapper
                    ->withMapping(type: Journey::class, mapping: FactoryMethod::using(method: 'fromRow'))
                    ->withMapping(type: Outing::class, mapping: Subtype::by(field: 'kind', types: [Journey::class]))
            ]
        ];
    }

    public static function factoriesDataProvider(): array
    {
        return [
            'A factory that takes a row'          => ['factory' => 'fromRow'],
            'A factory that takes the object'     => ['factory' => 'of'],
            'A factory that takes an array'       => ['factory' => 'fromParts'],
            'A factory that takes another object' => ['factory' => 'fromCoordinates']
        ];
    }
}
