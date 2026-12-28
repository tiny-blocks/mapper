<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use AppendIterator;
use ArrayIterator;
use ArrayObject;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Campaign;
use Test\TinyBlocks\Mapper\Models\Currencies;
use Test\TinyBlocks\Mapper\Models\Currency;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;

final class RepeatedKeyTest extends TestCase
{
    public function testToArrayWhenIntegerKeysDoNotRepeatThenTheyAreKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an iterable whose keys have gaps is written */
        $array = $mapper->toArray(source: new ArrayObject([5 => 'a', 9 => 'b']));

        /** @Then the keys are the same */
        self::assertSame([5 => 'a', 9 => 'b'], $array);
    }

    public function testToObjectWhenIntegerKeysRepeatThenEveryElementIsRead(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a reader of pages */
        $pages = new AppendIterator();

        /** @And a first page of currencies */
        $pages->append(new ArrayIterator(['BRL', 'USD']));

        /** @And a second page whose keys start again */
        $pages->append(new ArrayIterator(['BRL']));

        /** @When a collection is hydrated from the pages */
        $currencies = $mapper->toObject(type: Currencies::class, source: $pages);

        /** @Then no element is lost */
        self::assertEquals(
            Currencies::createFrom(elements: [Currency::BRL, Currency::USD, Currency::BRL]),
            $currencies
        );
    }

    public function testToArrayWhenKeysAreDiscardedThenEveryElementIsWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a reader of pages */
        $pages = new AppendIterator();

        /** @And a first page with a named element */
        $pages->append(new ArrayIterator([1, 'last' => 8]));

        /** @And a second page whose keys start again */
        $pages->append(new ArrayIterator([2, 'last' => 9]));

        /** @When the pages are written as a list */
        $array = $mapper->toArray(source: $pages, configuration: Configuration::default()->discardingKeys());

        /** @Then no element is lost */
        self::assertSame([1, 8, 2, 9], $array);
    }

    public function testToArrayWhenIntegerKeysRepeatThenEveryElementIsWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a reader of pages */
        $pages = new AppendIterator();

        /** @And a first page with a named element */
        $pages->append(new ArrayIterator([1, 2, 'last' => 8]));

        /** @And a second page whose keys start again */
        $pages->append(new ArrayIterator([3, 'last' => 9]));

        /** @When the pages are written */
        $array = $mapper->toArray(source: $pages);

        /** @Then the integer keys are renumbered, and the last value of a name wins */
        self::assertSame([1, 2, 'last' => 9, 3], $array);
    }

    public function testToObjectWhenVariadicFactoryReceivesRepeatedKeysThenEveryElementIsRead(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a reader of pages */
        $pages = new AppendIterator();

        /** @And a first page of discounts */
        $pages->append(new ArrayIterator([10, 20]));

        /** @And a second page whose keys start again */
        $pages->append(new ArrayIterator([30]));

        /** @When a campaign is hydrated with the pages */
        $campaign = $mapper->toObject(type: Campaign::class, source: ['discounts' => $pages]);

        /** @Then no element is lost */
        self::assertSame(['discounts' => [10, 20, 30]], $mapper->toArray(source: $campaign));
    }
}
