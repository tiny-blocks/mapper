<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Auction;
use Test\TinyBlocks\Mapper\Models\AuctionListing;
use Test\TinyBlocks\Mapper\Models\Dial;
use Test\TinyBlocks\Mapper\Models\Ledger;
use Test\TinyBlocks\Mapper\Models\Listing;
use Test\TinyBlocks\Mapper\Models\Marker;
use Test\TinyBlocks\Mapper\Models\Registry;
use Test\TinyBlocks\Mapper\Models\Snapshot;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\SnakeCase;

final class DynamicPropertyTest extends TestCase
{
    public function testToObjectWhenKeyCannotNameAPropertyThenItIsIgnored(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the state has a key that PHP refuses as a property */
        $snapshot = $mapper->toObject(
            type: Snapshot::class,
            source: ['id' => 's-1', 'state' => ["\0a" => 1, 'b' => 2]]
        );

        /** @Then the other keys are read */
        self::assertEquals((object) ['b' => 2], $snapshot->state);
    }

    public function testToObjectWhenObjectHasNoClassThenItsPropertiesAreRead(): void
    {
        /** @Given a mapper that rejects missing and unknown keys */
        $mapper = Mapper::create()
            ->rejectingUnknownKeys()
            ->rejectingMissingKeys();

        /** @When a snapshot is hydrated from JSON */
        $snapshot = $mapper->toObject(type: Snapshot::class, source: '{"id":"s-1","state":{"a":1,"b":[2]}}');

        /** @Then the state has every key of the document */
        self::assertEquals((object) ['a' => 1, 'b' => [2]], $snapshot->state);
    }

    public function testToArrayWhenObjectHasNoClassThenItsPropertiesAreWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a snapshot whose state came from a JSON document */
        $state = (object) ['a' => (object) ['b' => 1], '7' => null];

        /** @When the snapshot is written */
        $array = $mapper->toArray(source: new Snapshot(id: 's-1', state: $state));

        /** @Then the state is written at every depth, under its own keys */
        self::assertSame(['id' => 's-1', 'state' => ['a' => ['b' => 1], 7 => null]], $array);
    }

    public function testToArrayWhenClassAllowsDynamicPropertiesThenTheyAreWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a listing of a class that inherits dynamic properties */
        $listing = new AuctionListing(sku: 'pear');

        /** @And a property that its class does not declare */
        $listing->mark(name: 'color', value: 'red');

        /** @When the listing is written */
        $array = $mapper->toArray(source: $listing);

        /** @Then the dynamic property follows the declared ones, and the transient one stays out */
        self::assertSame(['sku' => 'pear', 'views' => 0, 'color' => 'red'], $array);
    }

    public function testToArrayWhenOptionsAreGivenThenTheyApplyToDynamicProperties(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a snapshot with a null, an omitted, and a named entry */
        $snapshot = new Snapshot(id: 's-1', state: (object) ['a' => null, 'b' => 2, 'c' => 3]);

        /** @When the snapshot is written with every option */
        $array = $mapper->toArray(
            source: $snapshot,
            configuration: Configuration::default()->omitting('b')->omittingNulls()->discardingKeys()
        );

        /** @Then only the named entry remains, under its name */
        self::assertSame(['id' => 's-1', 'state' => ['c' => 3]], $array);
    }

    public function testToObjectWhenDynamicClassHasATransientPropertyThenItIsNotRead(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the source has the transient property of a listing */
        $listing = $mapper->toObject(type: Listing::class, source: ['sku' => 'pear', 'token' => 'forged']);

        /** @Then the property keeps its own value */
        self::assertSame('secret', $listing->token);
    }

    public function testToObjectWhenClassAllowsDynamicPropertiesThenUnknownKeysAreKept(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @When a listing is hydrated with a key that its class does not declare */
        $listing = $mapper->toObject(
            type: AuctionListing::class,
            source: ['sku' => 'pear', 'views' => 3, 'color' => 'red']
        );

        /** @Then the written form has the declared values and the key */
        self::assertSame(['sku' => 'pear', 'views' => 3, 'color' => 'red'], $mapper->toArray(source: $listing));
    }

    public function testToArrayWhenSinglePropertyObjectHasDynamicOnesThenItsShapeIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a marker with one declared property */
        $marker = new Marker(id: 7);

        /** @And a property that its class does not declare */
        $marker->mark(name: 'color', value: 'red');

        /** @When the marker is written */
        $array = $mapper->toArray(source: $marker);

        /** @Then both properties are written by name */
        self::assertSame(['id' => 7, 'color' => 'red'], $array);
    }

    public function testToArrayWhenSinglePropertyObjectHasDynamicOnesThenItsHookRunsOnce(): void
    {
        /** @Given a dial whose turns are counted by the hook of its only property */
        $dial = new Dial();

        /** @And a position */
        $dial->position = 'north';

        /** @And a property that its class does not declare */
        $dial->mark(name: 'color', value: 'red');

        /** @And no turn so far */
        Dial::$turns = 0;

        /** @When the dial is written */
        Mapper::create()->toArray(source: $dial);

        /** @Then it was turned once */
        self::assertSame(1, Dial::$turns);
    }

    public function testToObjectWhenNamingStrategyRenamesAKeyThenItIsNotADynamicProperty(): void
    {
        /** @Given a mapper with keys in snake case */
        $mapper = Mapper::create()->withNaming(namingStrategy: SnakeCase::create());

        /** @When a ledger is hydrated with a key that its class does not declare */
        $ledger = $mapper->toObject(
            type: Ledger::class,
            source: ['pages' => 3, 'opened_by' => 'ada', 'color' => 'red']
        );

        /** @Then only that key is a dynamic property */
        self::assertSame(['pages' => 3, 'openedBy' => 'ada', 'color' => 'red'], (array) $ledger);
    }

    public function testToArrayWhenSubclassAddsAPropertyThenItIsWrittenOnceUnderItsOwnKey(): void
    {
        /** @Given a mapper with keys in snake case */
        $mapper = Mapper::create()->withNaming(namingStrategy: SnakeCase::create());

        /** @And an auction whose dynamic properties are allowed by its parent */
        $auction = new Auction(sku: 'pear');

        /** @And a property that no class declares */
        $auction->mark(name: 'color', value: 'red');

        /** @When the auction is written */
        $array = $mapper->toArray(source: $auction);

        /** @Then only that property is written as a dynamic one */
        self::assertSame(['closes_at' => '', 'sku' => 'pear', 'views' => 0, 'color' => 'red'], $array);
    }

    public function testToObjectWhenDynamicClassHasASinglePropertyThenItIsReadFromItsValue(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a marker is hydrated from its value alone */
        $marker = $mapper->toObject(type: Marker::class, source: [7]);

        /** @Then the declared property has the value */
        self::assertEquals(new Marker(id: 7), $marker);
    }

    public function testToArrayWhenSinglePropertyObjectHasNoDynamicOneThenItsValueIsWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a marker without dynamic properties is written */
        $array = $mapper->toArray(source: new Marker(id: 7));

        /** @Then the value stands alone */
        self::assertSame([7], $array);
    }

    public function testToObjectWhenClassSetsUnknownPropertiesItselfThenItsMethodIsNotCalled(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a registry is hydrated with a key that its class does not declare */
        $registry = $mapper->toObject(type: Registry::class, source: ['name' => 'main', 'color' => 'red']);

        /** @Then the key is ignored */
        self::assertSame(0, $registry->entries);
    }
}
