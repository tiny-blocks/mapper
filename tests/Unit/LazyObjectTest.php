<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use Test\TinyBlocks\Mapper\Models\Coordinates;
use Test\TinyBlocks\Mapper\Models\Listing;
use Test\TinyBlocks\Mapper\Models\Marker;
use Test\TinyBlocks\Mapper\Models\MemberId;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TypeError;

use function call_user_func_array;

final class LazyObjectTest extends TestCase
{
    public function testToArrayWhenALayoutObjectIsLazyThenItIsLoaded(): void
    {
        /** @Given a mapper that writes the coordinates in two columns */
        $mapper = Mapper::create()->withMapping(
            type: Coordinates::class,
            mapping: Layout::from(paths: ['latitude' => 'lat', 'longitude' => 'lng'])
        );

        /** @And coordinates that were written before */
        $mapper->toArray(source: new Coordinates(latitude: 1, longitude: 2));

        /** @And coordinates that are loaded on the first read */
        $ghost = new ReflectionClass(Coordinates::class)->newLazyGhost(
            static function (Coordinates $ghost): void {
                $ghost->__construct(latitude: 10, longitude: 20);
            }
        );

        /** @When the lazy coordinates are written */
        $array = $mapper->toArray(source: $ghost);

        /** @Then the columns have the loaded values */
        self::assertSame(['lat' => 10, 'lng' => 20], $array);
    }

    #[DataProvider('objectsDataProvider')]
    public function testToArrayWhenTheObjectIsALazyGhostThenItIsLoaded(
        string $type,
        array $expected,
        array $arguments
    ): void {
        /** @Given an object that fills itself on the first read */
        $ghost = new ReflectionClass($type)->newLazyGhost(static function (object $ghost) use ($arguments): void {
            call_user_func_array([$ghost, '__construct'], $arguments);
        });

        /** @When it is written */
        $array = Mapper::create()->toArray(source: $ghost);

        /** @Then the loaded values are written */
        self::assertSame($expected, $array);
    }

    #[DataProvider('objectsDataProvider')]
    public function testToArrayWhenTheObjectIsALazyProxyThenItIsLoaded(
        string $type,
        array $expected,
        array $arguments
    ): void {
        /** @Given an object that finds the real one on the first read */
        $proxy = new ReflectionClass($type)->newLazyProxy(static fn(): object => new $type(...$arguments));

        /** @When it is written */
        $array = Mapper::create()->toArray(source: $proxy);

        /** @Then the loaded values are written */
        self::assertSame($expected, $array);
    }

    #[DataProvider('dynamicObjectsDataProvider')]
    public function testToArrayWhenTheLoadingAddsADynamicPropertyThenItIsWritten(object $source, array $expected): void
    {
        /** @Given a configuration that leaves out every declared property */
        $configuration = Configuration::default()->omitting('id', 'sku', 'views');

        /** @When an object that gains a dynamic property on its loading is written */
        $array = Mapper::create()->toArray(source: $source, configuration: $configuration);

        /** @Then the property that it gained is written */
        self::assertSame($expected, $array);
    }

    public function testToArrayWhenALayoutObjectIsALoadedProxyThenItsValuesAreWritten(): void
    {
        /** @Given a mapper that writes the coordinates in two columns */
        $mapper = Mapper::create()->withMapping(
            type: Coordinates::class,
            mapping: Layout::from(paths: ['latitude' => 'lat', 'longitude' => 'lng'])
        );

        /** @And coordinates that find the real ones on the first read */
        $proxy = new ReflectionClass(Coordinates::class)->newLazyProxy(
            static fn(): Coordinates => new Coordinates(latitude: 10, longitude: 20)
        );

        /** @And the real ones were already found */
        new ReflectionClass(Coordinates::class)->initializeLazyObject($proxy);

        /** @When the coordinates are written */
        $array = $mapper->toArray(source: $proxy);

        /** @Then the columns have the values of the real ones */
        self::assertSame(['lat' => 10, 'lng' => 20], $array);
    }

    #[DataProvider('typesDataProvider')]
    public function testToArrayWhenALazyObjectFailsToLoadThenItsErrorReachesTheCaller(string $type): void
    {
        /** @Given a table that was never read */
        $reads = 0;

        /** @And an object whose loading fails */
        $ghost = new ReflectionClass($type)->newLazyGhost(static function () use (&$reads): never {
            $reads++;

            throw new TypeError("Read {$reads} found no value.");
        });

        /** @Then the error of the first and only read is raised */
        $this->expectException(TypeError::class);
        $this->expectExceptionMessage('Read 1 found no value.');

        /** @When it is written */
        Mapper::create()->toArray(source: $ghost);
    }

    public function testToArrayWhenAPropertyIsReadWithoutLoadingThenTheObjectIsLoaded(): void
    {
        /** @Given coordinates that are loaded on the first read */
        $ghost = new ReflectionClass(Coordinates::class)->newLazyGhost(
            static function (Coordinates $ghost): void {
                $ghost->__construct(latitude: 10, longitude: 20);
            }
        );

        /** @And a latitude whose read loads nothing */
        new ReflectionProperty(Coordinates::class, 'latitude')->skipLazyInitialization($ghost);

        /** @When the coordinates are written */
        $array = Mapper::create()->toArray(source: $ghost);

        /** @Then no value is lost */
        self::assertSame(['latitude' => 10, 'longitude' => 20], $array);
    }

    public static function typesDataProvider(): array
    {
        return [
            'one property'       => ['type' => MemberId::class],
            'several properties' => ['type' => Coordinates::class]
        ];
    }

    public static function objectsDataProvider(): array
    {
        return [
            'one property'       => [
                'type'      => MemberId::class,
                'expected'  => ['m-1'],
                'arguments' => ['m-1']
            ],
            'several properties' => [
                'type'      => Coordinates::class,
                'expected'  => ['latitude' => 10, 'longitude' => 20],
                'arguments' => [10, 20]
            ]
        ];
    }

    public static function dynamicObjectsDataProvider(): array
    {
        return [
            'one property'       => [
                'source'   => new ReflectionClass(Marker::class)->newLazyGhost(static function (Marker $ghost): void {
                    $ghost->mark(name: 'color', value: 'red');
                }),
                'expected' => ['color' => 'red']
            ],
            'several properties' => [
                'source'   => new ReflectionClass(Listing::class)->newLazyGhost(static function (Listing $ghost): void {
                    $ghost->mark(name: 'color', value: 'red');
                }),
                'expected' => ['color' => 'red']
            ]
        ];
    }
}
