<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\CalendarEvent;
use Test\TinyBlocks\Mapper\Models\Camera;
use Test\TinyBlocks\Mapper\Models\Keywords;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\Pair;
use Test\TinyBlocks\Mapper\Models\PaymentMethod;
use Test\TinyBlocks\Mapper\Models\Pix;
use Test\TinyBlocks\Mapper\Models\Stickers;
use Test\TinyBlocks\Mapper\Models\Studio;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;
use TinyBlocks\Mapper\NamingStrategy;
use TinyBlocks\Mapper\Subtype;

final class RenamedParameterTest extends TestCase
{
    public function testToObjectWhenCollectionRenamesItsParameterThenItIsCreated(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the collection is hydrated */
        $collection = $mapper->toObject(type: Keywords::class, source: ['a', 'b']);

        /** @Then it received its elements */
        self::assertSame(['a', 'b'], $mapper->toArray(source: $collection));
    }

    public function testToObjectWhenNamingStrategyRenamesItsParametersThenKeysAreRead(): void
    {
        /** @Given a naming strategy that renames its parameters */
        $naming = new class implements NamingStrategy {
            public function toSourceKey(string $name): string
            {
                return strtoupper($name);
            }

            public function derivedColumn(array $path): string
            {
                return implode('-', $path);
            }
        };

        /** @And a mapper with the strategy */
        $mapper = Mapper::create()->withNaming(namingStrategy: $naming);

        /** @When a pair is hydrated */
        $object = $mapper->toObject(type: Pair::class, source: ['FIRST' => 'a', 'SECOND' => 'b']);

        /** @Then the keys follow the strategy */
        self::assertEquals(new Pair(first: 'a', second: 'b'), $object);
    }

    public function testToObjectAndToArrayWhenMappingRenamesItsParametersThenItIsCalled(): void
    {
        /** @Given a mapping that renames its parameters */
        $mapping = new class implements Mapping {
            public function read(mixed $text, MappingContext $caller): object
            {
                return new MemberId(value: strrev($text));
            }

            public function write(object $memberId, MappingContext $caller): mixed
            {
                return $memberId::class;
            }
        };

        /** @And a mapper with the mapping */
        $mapper = Mapper::create()->withMapping(type: MemberId::class, mapping: $mapping);

        /** @When a member id is read and written */
        $array = $mapper->toArray(source: $mapper->toObject(type: MemberId::class, source: 'm-1'));

        /** @Then both methods received their arguments */
        self::assertSame([MemberId::class], $array);
    }

    public function testToObjectWhenCollectionWithTypedElementsRenamesItsParameterThenItIsCreated(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the collection is hydrated */
        $collection = $mapper->toObject(type: Stickers::class, source: ['a', 'b']);

        /** @Then it received its elements */
        self::assertSame(['a', 'b'], $mapper->toArray(source: $collection));
    }

    public function testToObjectWhenNamingStrategyOfASubtypeRenamesItsParametersThenTheCaseIsRead(): void
    {
        /** @Given a naming strategy that renames its parameters */
        $naming = new class implements NamingStrategy {
            public function toSourceKey(string $name): string
            {
                return strtoupper($name);
            }

            public function derivedColumn(array $path): string
            {
                return implode('-', $path);
            }
        };

        /** @And a mapper that names the cases with it */
        $mapper = Mapper::create()->withMapping(
            type: PaymentMethod::class,
            mapping: Subtype::by(field: 'type', types: [Pix::class], naming: $naming)
        );

        /** @When a payment method is hydrated */
        $pix = $mapper->toObject(type: PaymentMethod::class, source: ['type' => 'PIX', 'payerId' => 'ada']);

        /** @Then the case of the strategy is selected */
        self::assertEquals(new Pix(payerId: 'ada'), $pix);
    }

    public function testToObjectWhenNamingStrategyWithAFactoryRenamesItsParametersThenKeysAreRead(): void
    {
        /** @Given a naming strategy that renames its parameters */
        $naming = new class implements NamingStrategy {
            public function toSourceKey(string $name): string
            {
                return strtoupper($name);
            }

            public function derivedColumn(array $path): string
            {
                return implode('-', $path);
            }
        };

        /** @And a mapper with the strategy and a factory */
        $mapper = Mapper::create()
            ->withNaming(namingStrategy: $naming)
            ->withMapping(type: CalendarEvent::class, mapping: FactoryMethod::using(method: 'of'));

        /** @When an event is hydrated */
        $object = $mapper->toObject(type: CalendarEvent::class, source: ['TITLE' => 'a', 'COLOR' => 'red']);

        /** @Then the keys follow the strategy */
        self::assertEquals(CalendarEvent::of(title: 'a', color: 'red'), $object);
    }

    public function testToObjectWhenNamingStrategyWithALayoutRenamesItsParametersThenColumnsAreRead(): void
    {
        /** @Given a naming strategy that renames its parameters */
        $naming = new class implements NamingStrategy {
            public function toSourceKey(string $name): string
            {
                return strtoupper($name);
            }

            public function derivedColumn(array $path): string
            {
                return implode('-', $path);
            }
        };

        /** @And a mapper with the strategy and a Layout */
        $mapper = Mapper::create()
            ->withNaming(namingStrategy: $naming)
            ->withMapping(type: Studio::class, mapping: Layout::from(paths: []));

        /** @When a studio is hydrated from its columns */
        $object = $mapper->toObject(
            type: Studio::class,
            source: ['tag' => 'a', 'mainCamera-shotCount' => 7, 'mainCamera-serialNumber' => 's-1']
        );

        /** @Then the keys follow the strategy */
        self::assertEquals(new Studio(tag: 'a', mainCamera: new Camera(shotCount: 7, serialNumber: 's-1')), $object);
    }
}
