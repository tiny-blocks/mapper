<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Batch;
use Test\TinyBlocks\Mapper\Models\Chapter;
use Test\TinyBlocks\Mapper\Models\Directory;
use Test\TinyBlocks\Mapper\Models\Enclosure;
use Test\TinyBlocks\Mapper\Models\FlatTariff;
use Test\TinyBlocks\Mapper\Models\Flight;
use Test\TinyBlocks\Mapper\Models\Follower;
use Test\TinyBlocks\Mapper\Models\Handle;
use Test\TinyBlocks\Mapper\Models\Launch;
use Test\TinyBlocks\Mapper\Models\Medley;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\MemberIds;
use Test\TinyBlocks\Mapper\Models\Pin;
use Test\TinyBlocks\Mapper\Models\Playlist;
use Test\TinyBlocks\Mapper\Models\Point;
use Test\TinyBlocks\Mapper\Models\Priority;
use Test\TinyBlocks\Mapper\Models\Recipient;
use Test\TinyBlocks\Mapper\Models\Route;
use Test\TinyBlocks\Mapper\Models\Serial;
use Test\TinyBlocks\Mapper\Models\Severity;
use Test\TinyBlocks\Mapper\Models\Siren;
use Test\TinyBlocks\Mapper\Models\Takeoff;
use Test\TinyBlocks\Mapper\Models\Tariff;
use Test\TinyBlocks\Mapper\Models\Title;
use Test\TinyBlocks\Mapper\Models\Tray;
use Test\TinyBlocks\Mapper\Models\Urgency;
use Test\TinyBlocks\Mapper\Models\Zoning;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Subtype;

final class SoleParameterTest extends TestCase
{
    #[DataProvider('sourcesDataProvider')]
    public function testToObjectWhenFactoryTakesOneParameterThenItReceivesItsValue(
        Mapper $mapper,
        mixed $source,
        object $expected
    ): void {
        /** @Given a mapper that builds a type through a factory of one parameter */
        /** @When the type is read */
        $object = $mapper->toObject(type: $expected::class, source: $source);

        /** @Then the factory received the value of its parameter */
        self::assertEquals($expected, $object);
    }

    public function testToObjectWhenOneElementListIsNestedThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper that builds Handle through its factory */
        $mapper = Mapper::create()->withMapping(type: Handle::class, mapping: FactoryMethod::using(method: 'of'));

        /** @Then an exception describing the received value is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('must be of type string, array given');

        /** @When a follower is read with a list in the place of the handle */
        $mapper->toObject(type: Follower::class, source: ['id' => 1, 'held' => ['ada']]);
    }

    public function testToObjectWhenAnObjectParameterReceivesAListThenItsKeysAreRequired(): void
    {
        /** @Given a strict mapper that builds Pin through a factory whose parameter is an object */
        $mapper = Mapper::create()
            ->withMapping(type: Pin::class, mapping: FactoryMethod::using(method: 'of'))
            ->rejectingMissingKeys();

        /** @Then an exception naming a key of that object is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Missing source key "latitude"');

        /** @When a pin is read from a list with one value */
        $mapper->toObject(type: Pin::class, source: [1]);
    }

    public function testToObjectWhenParameterIsNamedAndMapperIsStrictThenUnexpectedKeyIsRaised(): void
    {
        /** @Given a strict mapper that builds Handle through its factory */
        $mapper = Mapper::create()
            ->withMapping(type: Handle::class, mapping: FactoryMethod::using(method: 'of'))
            ->rejectingUnknownKeys();

        /** @Then an exception naming the unknown key is raised */
        $this->expectException(UnexpectedKey::class);
        $this->expectExceptionMessage('Unknown source key "admin"');

        /** @When a handle is read by name with another key */
        $mapper->toObject(type: Handle::class, source: ['value' => 'ada', 'admin' => true]);
    }

    public function testToObjectWhenPropertyOutsideTheParameterIsGivenAndMapperIsStrictThenItIsKnown(): void
    {
        /** @Given a strict mapper that builds Handle through a factory whose parameter has another name */
        $mapper = Mapper::create()
            ->withMapping(type: Handle::class, mapping: FactoryMethod::using(method: 'of'))
            ->rejectingUnknownKeys();

        /** @When a handle is read by the name of the parameter and of the property */
        $handle = $mapper->toObject(type: Handle::class, source: ['name' => 'Ada', 'value' => 'grace']);

        /** @Then the parameter has the value under its own name */
        self::assertSame('ada', $handle->value);
    }

    public static function sourcesDataProvider(): array
    {
        $handles = Mapper::create()->withMapping(type: Handle::class, mapping: FactoryMethod::using(method: 'of'));
        $levels = Mapper::create()->withMapping(type: Urgency::class, mapping: FactoryMethod::using(method: 'of'));
        $rosters = Mapper::create()->withMapping(type: Playlist::class, mapping: FactoryMethod::using(method: 'of'));
        $routes = Mapper::create()->withMapping(type: Route::class, mapping: FactoryMethod::using(method: 'of'));
        $releases = Mapper::create()->withMapping(type: Launch::class, mapping: FactoryMethod::using(method: 'of'));
        $zonings = Mapper::create()
            ->withMapping(type: Zoning::class, mapping: FactoryMethod::using(method: 'of'))
            ->withMapping(type: Tariff::class, mapping: Subtype::by(field: 'type', types: [FlatTariff::class]));
        $directories = Mapper::create()->withMapping(
            type: Directory::class,
            mapping: FactoryMethod::using(method: 'of')
        );
        $recipients = Mapper::create()
            ->withMapping(type: Recipient::class, mapping: FactoryMethod::using(method: 'of'))
            ->withMapping(type: Handle::class, mapping: Codec::from(
                decode: static fn(array $names): Handle => new Handle(value: implode(' ', $names)),
                encode: static fn(Handle $handle): array => explode(' ', $handle->value)
            ));
        $memberIds = MemberIds::createFrom(elements: ['memberIds' => new MemberId(value: 'm-1')]);
        $others = array_reduce(
            [Chapter::class, Enclosure::class, Flight::class, Medley::class, Siren::class, Tray::class],
            static fn(Mapper $mapper, string $type): Mapper => $mapper->withMapping(
                type: $type,
                mapping: FactoryMethod::using(method: 'of')
            ),
            Mapper::create()
        );
        $flight = new Flight(takeoff: new Takeoff('2026-01-01T00:00:00+00:00'));
        $zoning = Zoning::of(type: new FlatTariff(cents: 5));
        $launch = new Launch(at: new DateTimeImmutable('2026-01-01T00:00:00+00:00'));
        $directory = Directory::of(memberIds: MemberIds::createFrom(elements: [new MemberId(value: 'm-1')]));

        return [
            'text alone'                            => [$handles, 'Ada', new Handle(value: 'ada')],
            'text in a list'                        => [$handles, ['Ada'], new Handle(value: 'ada')],
            'text under its property'               => [$handles, ['value' => 'Ada'], new Handle(value: 'ada')],
            'text under its parameter'              => [$handles, ['name' => 'Ada'], new Handle(value: 'ada')],
            'enum in a list'                        => [$levels, [2], new Urgency(value: Priority::HIGH)],
            'enum under a name of its own property' => [
                $levels,
                ['value' => 2],
                new Urgency(value: Priority::HIGH)
            ],
            'date in a list'                        => [$releases, ['2026-01-01T00:00:00+00:00'], $launch],
            'date under its name'                   => [$releases, ['at' => '2026-01-01T00:00:00+00:00'], $launch],
            'variadic text in a list'               => [$rosters, ['a', 'b'], new Playlist(tracks: ['a', 'b'])],
            'variadic text under its name'          => [
                $rosters,
                ['tracks' => ['a', 'b']],
                new Playlist(tracks: ['a', 'b'])
            ],
            'variadic objects in a list'            => [
                $routes,
                [['latitude' => 1, 'longitude' => 2]],
                new Route(name: 'main', stops: [new Point(latitude: 1, longitude: 2)])
            ],
            'variadic objects in an empty list'     => [$routes, [], new Route(name: 'main', stops: [])],
            'subtype by its own fields'             => [$zonings, ['type' => 'flat_tariff', 'cents' => 5], $zoning],
            'subtype under the name of its field'   => [
                $zonings,
                ['type' => ['type' => 'flat_tariff', 'cents' => 5]],
                $zoning
            ],
            'collection from its elements'          => [$directories, ['m-1'], $directory],
            'collection with the key of its own'    => [
                $directories,
                ['memberIds' => 'm-1'],
                Directory::of(memberIds: $memberIds)
            ],
            'object with a property of that name'   => [
                $others,
                ['title' => 'Intro'],
                new Chapter(title: new Title(title: 'Intro'))
            ],
            'pure enum under the key called name'   => [
                $others,
                ['name' => 'HIGH'],
                new Siren(name: Severity::HIGH)
            ],
            'date with a property of that name'     => [
                $others,
                ['takeoff' => '2026-01-01T00:00:00+00:00'],
                $flight
            ],
            'scalar codec in a list'                => [
                $others,
                ['a-1'],
                new Enclosure(serial: Serial::from(value: 'a-1'))
            ],
            'scalar codec that also takes a list'   => [$others, [5], new Tray(batch: Batch::from(value: [5]))],
            'variadic of any value in a list'       => [$others, ['a', 'b'], new Medley(tracks: [['a', 'b']])],
            'codec of an array in a list'           => [
                $recipients,
                ['ada'],
                new Recipient(handle: new Handle(value: 'ada'))
            ]
        ];
    }
}
