<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Amounts;
use Test\TinyBlocks\Mapper\Models\Currencies;
use Test\TinyBlocks\Mapper\Models\Currency;
use Test\TinyBlocks\Mapper\Models\Holidays;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\MemberIds;
use Test\TinyBlocks\Mapper\Models\Statement;
use Test\TinyBlocks\Mapper\Models\Team;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;

final class ScalarCollectionTest extends TestCase
{
    public function testToObjectWhenElementIsNullThenTheElementIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the element is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map element "0" of %s: Cannot resolve';
        $this->expectExceptionMessage(sprintf($template, MemberIds::class));

        /** @When a collection is hydrated with a null element */
        $mapper->toObject(type: MemberIds::class, source: [null]);
    }

    public function testToObjectWhenElementIsInvalidThenTheElementIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the element is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map element "1" of %s: No case matches "EUR"';
        $this->expectExceptionMessage(sprintf($template, Currencies::class));

        /** @When a collection is hydrated with an unknown currency */
        $mapper->toObject(type: Currencies::class, source: ['BRL', 'EUR']);
    }

    public function testToObjectWhenElementsAreInstancesThenTheyAreUsedAsIs(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a member id */
        $memberId = new MemberId(value: 'a');

        /** @When a collection is hydrated from the instance */
        $memberIds = $mapper->toObject(type: MemberIds::class, source: [$memberId]);

        /** @Then the collection holds the same instance */
        self::assertSame([$memberId], iterator_to_array($memberIds));
    }

    public function testToObjectWhenElementsAreJsonDocumentsThenTheyAreDecoded(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a collection of objects is hydrated from JSON strings */
        $amounts = $mapper->toObject(type: Amounts::class, source: ['{"amount":10,"currency":"BRL"}']);

        /** @Then each document becomes an element */
        self::assertEquals(
            Amounts::createFrom(elements: [new Amount(amount: 10, currency: Currency::BRL)]),
            $amounts
        );
    }

    public function testToObjectWhenElementsAreJsonListsThenCollectionsAreBuilt(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a collection of collections is hydrated from JSON strings */
        $statement = $mapper->toObject(type: Statement::class, source: ['["BRL","USD"]']);

        /** @Then each list becomes a collection */
        self::assertSame([['BRL', 'USD']], $mapper->toArray(source: $statement));
    }

    public function testToObjectAndToArrayWhenCollectionOfDatesThenRoundTripIsLossless(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a collection of dates */
        $original = Holidays::createFrom(elements: [new DateTimeImmutable('2026-01-01T00:00:00+00:00')]);

        /** @When the collection is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: Holidays::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt collection equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectAndToArrayWhenCollectionOfEnumsThenRoundTripIsLossless(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a collection of enum cases */
        $original = Currencies::createFrom(elements: [Currency::BRL, Currency::USD]);

        /** @When the collection is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: Currencies::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt collection equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectAndToArrayWhenCollectionOfWrappersThenRoundTripIsLossless(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a collection of member ids */
        $original = MemberIds::createFrom(elements: [
            'first'  => new MemberId(value: 'a'),
            'second' => new MemberId(value: 'b')
        ]);

        /** @When the collection is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: MemberIds::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt collection equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectAndToArrayWhenNestedCollectionOfWrappersThenRoundTripIsLossless(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a team holding member ids */
        $original = new Team(
            name: 'core',
            memberIds: MemberIds::createFrom(elements: [new MemberId(value: 'a')])
        );

        /** @When the team is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: Team::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt team equals the original */
        self::assertEquals($original, $rebuilt);
    }
}
