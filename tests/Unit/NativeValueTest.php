<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use BcMath\Number;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Balance;
use Test\TinyBlocks\Mapper\Models\Branch;
use Test\TinyBlocks\Mapper\Models\BranchZone;
use Test\TinyBlocks\Mapper\Models\Endpoint;
use Test\TinyBlocks\Mapper\Models\Office;
use Test\TinyBlocks\Mapper\Models\Rate;
use Test\TinyBlocks\Mapper\Models\Region;
use Test\TinyBlocks\Mapper\Models\Website;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\SnakeCase;
use Uri\Rfc3986\Uri;
use Uri\WhatWg\Url;

final class NativeValueTest extends TestCase
{
    #[DataProvider('numbersDataProvider')]
    public function testToObjectWhenNumberIsGivenAloneThenItIsBuilt(int|string $total): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a balance is hydrated with the number alone */
        $balance = $mapper->toObject(type: Balance::class, source: ['owner' => 'ada', 'total' => $total]);

        /** @Then the number is built without a loss */
        self::assertEquals(new Number($total), $balance->total);
    }

    public function testToArrayWhenTimeZoneIsASubclassThenItsNameIsWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a branch whose time zone has a class of its own is written */
        $array = $mapper->toArray(source: new Branch(city: 'Rome', zone: new BranchZone('Europe/Rome')));

        /** @Then the name of the time zone is written */
        self::assertSame(['city' => 'Rome', 'zone' => 'Europe/Rome'], $array);
    }

    public function testToObjectWhenTimeZoneIsASubclassThenItsClassIsBuilt(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a branch is hydrated from the name of its time zone */
        $branch = $mapper->toObject(type: Branch::class, source: ['city' => 'Rome', 'zone' => 'Europe/Rome']);

        /** @Then the time zone has its own class and the name */
        self::assertEquals(new BranchZone('Europe/Rome'), $branch->zone);
    }

    public function testToArrayWhenNumberIsTheOnlyPropertyThenItsNameIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an object that holds only a number is written */
        $array = $mapper->toArray(source: new Rate(percent: new Number('0.5')));

        /** @Then the object keeps its shape */
        self::assertSame(['percent' => ['value' => '0.5', 'scale' => 1]], $array);
    }

    public function testToObjectAndToArrayWhenUriIsHeldThenItsRawTextIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And the JSON of an endpoint with an RFC 3986 URI */
        $json = $mapper->toJson(source: new Endpoint(
            name: 'home',
            uri: new Uri('HTTPS://EXAMPLE.com/%7Efoo/../a')
        ));

        /** @When it is read and written again */
        $array = $mapper->toArray(source: $mapper->toObject(type: Endpoint::class, source: $json));

        /** @Then its text is kept */
        self::assertSame(['uri' => 'HTTPS://EXAMPLE.com/%7Efoo/../a', 'name' => 'home'], $array);
    }

    public function testToArrayWhenTimeZoneIsTheOnlyPropertyThenItsNameIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an object that holds only a time zone is written */
        $array = $mapper->toArray(source: new Region(zone: new DateTimeZone('Asia/Tokyo')));

        /** @Then the object keeps its shape */
        self::assertSame(['zone' => 'Asia/Tokyo'], $array);
    }

    public function testToObjectAndToArrayWhenNumberIsHeldThenItsPartsAreKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And the JSON of a balance with a number of arbitrary precision */
        $json = $mapper->toJson(source: new Balance(
            owner: 'ada',
            total: new Number('1.50')
        ));

        /** @When it is read and written again */
        $array = $mapper->toArray(source: $mapper->toObject(type: Balance::class, source: $json));

        /** @Then its text is kept */
        self::assertSame(['owner' => 'ada', 'total' => ['value' => '1.50', 'scale' => 2]], $array);
    }

    public function testToObjectAndToArrayWhenTimeZoneIsHeldThenItsNameIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And the JSON of an office with a time zone */
        $json = $mapper->toJson(source: new Office(
            city: 'Paris',
            zone: new DateTimeZone('Europe/Paris')
        ));

        /** @When it is read and written again */
        $array = $mapper->toArray(source: $mapper->toObject(type: Office::class, source: $json));

        /** @Then its text is kept */
        self::assertSame(['city' => 'Paris', 'zone' => 'Europe/Paris'], $array);
    }

    public function testToObjectAndToArrayWhenUrlIsHeldThenItsAsciiTextIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And the JSON of a website with a WHATWG URL */
        $json = $mapper->toJson(source: new Website(
            name: 'home',
            url: new Url('https://exämple.com/a')
        ));

        /** @When it is read and written again */
        $array = $mapper->toArray(source: $mapper->toObject(type: Website::class, source: $json));

        /** @Then its text is kept */
        self::assertSame(['url' => 'https://xn--exmple-cua.com/a', 'name' => 'home'], $array);
    }

    public function testToObjectAndToArrayWhenTimeZoneIsTopLevelThenItsNameIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the written form of a time zone is read */
        $zone = $mapper->toObject(
            type: DateTimeZone::class,
            source: $mapper->toArray(source: new DateTimeZone('+02:00'))
        );

        /** @Then the same time zone is built */
        self::assertSame('+02:00', $zone->getName());
    }

    public function testToObjectWhenNumberHasAnUnknownKeyThenUnexpectedKeyIsRaised(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @Then an exception naming the key is raised */
        $this->expectException(UnexpectedKey::class);
        $this->expectExceptionMessage('Unknown source key "unit" while mapping BcMath\Number.');

        /** @When a number with a key of its own is hydrated */
        $mapper->toObject(type: Number::class, source: ['value' => '1.5', 'scale' => 1, 'unit' => 'kg']);
    }

    public function testToObjectAndToArrayWhenLayoutHasANumberThenItsColumnsAreKept(): void
    {
        /** @Given a mapper with a Layout on Balance */
        $mapper = Mapper::create()
            ->withNaming(namingStrategy: SnakeCase::create())
            ->withMapping(type: Balance::class, mapping: Layout::from(paths: []));

        /** @When a balance is read from its columns and written again */
        $array = $mapper->toArray(source: $mapper->toObject(
            type: Balance::class,
            source: ['owner' => 'ada', 'total_value' => '1.50', 'total_scale' => 2]
        ));

        /** @Then the row is the same */
        self::assertSame(['owner' => 'ada', 'total_value' => '1.50', 'total_scale' => 2], $array);
    }

    #[DataProvider('unfitNativeValuesDataProvider')]
    public function testToObjectWhenNativeValueDoesNotFitThenUnmappableSourceIsRaised(
        string $type,
        array $source,
        string $message
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing the refusal is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When the type is hydrated with the value */
        $mapper->toObject(type: $type, source: $source);
    }

    public function testToArrayWhenTimeZoneWasStoredAsAnEmptyArrayThenItIsStillWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an office read from a document that lost the time zone */
        $office = $mapper->toObject(type: Office::class, source: ['city' => 'Paris', 'zone' => []]);

        /** @When the office is written again */
        $array = $mapper->toArray(source: $office);

        /** @Then the document is the same */
        self::assertSame(['city' => 'Paris', 'zone' => []], $array);
    }

    public static function numbersDataProvider(): array
    {
        return [
            'Text'    => ['total' => '1.50'],
            'Integer' => ['total' => 7]
        ];
    }

    public static function unfitNativeValuesDataProvider(): array
    {
        return [
            'Zone that does not exist' => [
                'type'    => Office::class,
                'source'  => ['zone' => 'Mars/Base'],
                'message' => 'Cannot build DateTimeZone from "Mars/Base".'
            ],
            'Zone with a null byte'    => [
                'type'    => Office::class,
                'source'  => ['zone' => "U\0C"],
                'message' => 'Cannot build DateTimeZone from "U\u0000C".'
            ],
            'Zone as a number'         => [
                'type'    => Office::class,
                'source'  => ['zone' => 5],
                'message' => 'Cannot resolve DateTimeZone from value of type int.'
            ],
            'Malformed URI'            => [
                'type'    => Endpoint::class,
                'source'  => ['uri' => 'http://[a'],
                'message' => 'Cannot build Uri\Rfc3986\Uri from "http://[a".'
            ],
            'Malformed URL'            => [
                'type'    => Website::class,
                'source'  => ['url' => 'home'],
                'message' => 'Cannot build Uri\WhatWg\Url from "home".'
            ],
            'Number as a float'        => [
                'type'    => Balance::class,
                'source'  => ['total' => 1.5],
                'message' => 'Cannot resolve BcMath\Number from value of type float.'
            ],
            'Number without its value' => [
                'type'    => Balance::class,
                'source'  => ['total' => ['scale' => 2]],
                'message' => 'Missing source key "value" while mapping BcMath\Number.'
            ]
        ];
    }
}
