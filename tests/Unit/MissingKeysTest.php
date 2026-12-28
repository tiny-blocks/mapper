<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\AnnualPlan;
use Test\TinyBlocks\Mapper\Models\CalendarEvent;
use Test\TinyBlocks\Mapper\Models\Draft;
use Test\TinyBlocks\Mapper\Models\Journal;
use Test\TinyBlocks\Mapper\Models\LifetimePlan;
use Test\TinyBlocks\Mapper\Models\Order;
use Test\TinyBlocks\Mapper\Models\Parcel;
use Test\TinyBlocks\Mapper\Models\Recipient;
use Test\TinyBlocks\Mapper\Models\Rectangle;
use Test\TinyBlocks\Mapper\Models\Subscription;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;

final class MissingKeysTest extends TestCase
{
    public function testRejectingMissingKeysThenTheOriginalStaysLenient(): void
    {
        /** @Given a base mapper */
        $base = Mapper::create();

        /** @And a strict copy of it */
        $strict = $base->rejectingMissingKeys();

        /** @When the base maps an incomplete source */
        $amount = $base->toObject(type: Amount::class, source: ['amount' => 5]);

        /** @Then the present property is read */
        self::assertSame(5, $amount->amount);

        /** @And the copy is another mapper */
        self::assertNotSame($base, $strict);
    }

    public function testToObjectWhenComputedColumnIsAbsentThenItIsNotRequired(): void
    {
        /** @Given a strict mapper with a Layout on Rectangle, whose unit is computed */
        $mapper = Mapper::create()
            ->withMapping(type: Rectangle::class, mapping: Layout::from(paths: []))
            ->rejectingMissingKeys();

        /** @When a row without the unit is read */
        $rectangle = $mapper->toObject(type: Rectangle::class, source: ['width' => 2, 'height' => 3]);

        /** @Then the rectangle is built */
        self::assertEquals(new Rectangle(width: 2, height: 3), $rectangle);
    }

    public function testToObjectWhenPropertyDeclaresItsOwnDefaultThenItIsKept(): void
    {
        /** @Given a mapper that rejects missing keys */
        $mapper = Mapper::create()->rejectingMissingKeys();

        /** @When a Draft is hydrated without its revision */
        $draft = $mapper->toObject(type: Draft::class, source: ['title' => 'Plan']);

        /** @Then the revision holds the default of the property */
        self::assertSame(1, $draft->revision);
    }

    public function testToObjectWhenDefaultIsAnObjectThenEachInstanceHoldsItsOwn(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When invoked twice */
        $first = $mapper->toObject(type: Journal::class, source: ['title' => 'Trip']);
        $second = $mapper->toObject(type: Journal::class, source: ['title' => 'Trip']);

        /** @Then the default object is not shared */
        self::assertNotSame($first->entries, $second->entries);
    }

    public function testToObjectWhenTheKeyOfTheOnlyPropertyIsAbsentThenItIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the missing key is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Missing source key "handle"');

        /** @When a Recipient is hydrated from an array with another key */
        $mapper->toObject(type: Recipient::class, source: ['name' => 'ada']);
    }

    public function testToObjectWhenOptionalKeyIsPresentThenItsValueWinsOverTheDefault(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Subscription is hydrated with a number of seats */
        $subscription = $mapper->toObject(type: Subscription::class, source: ['plan' => 'pro', 'seats' => 9]);

        /** @Then the source value is kept */
        self::assertSame(9, $subscription->seats);
    }

    public function testToObjectWhenOptionalKeysAreAbsentThenConstructorDefaultsAreApplied(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Subscription is hydrated from its only required key */
        $subscription = $mapper->toObject(type: Subscription::class, source: ['plan' => 'pro']);

        /** @Then every other property holds the default of its constructor parameter */
        self::assertEquals(new Subscription(plan: 'pro'), $subscription);
    }

    public function testToObjectWhenOptionalFactoryParameterIsAbsentThenItsDefaultIsApplied(): void
    {
        /** @Given a mapper that builds CalendarEvent through its factory */
        $mapper = Mapper::create()->withMapping(
            type: CalendarEvent::class,
            mapping: FactoryMethod::using(method: 'of')
        );

        /** @When a CalendarEvent is hydrated without its color */
        $event = $mapper->toObject(type: CalendarEvent::class, source: ['title' => 'launch']);

        /** @Then the default of the factory parameter is applied */
        self::assertEquals(CalendarEvent::of(title: 'launch'), $event);
    }

    public function testToObjectWhenMapperRejectsMissingAndUnknownKeysThenMissingKeysAreRefused(): void
    {
        /** @Given a mapper that rejects missing and unknown keys */
        $mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

        /** @Then an exception naming the missing key is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Missing source key "currency"');

        /** @When an Amount is hydrated without its currency */
        $mapper->toObject(type: Amount::class, source: ['amount' => 5]);
    }

    public function testToObjectWhenMapperRejectsUnknownAndMissingKeysThenUnknownKeysAreRefused(): void
    {
        /** @Given a mapper that rejects unknown and missing keys */
        $mapper = Mapper::create()->rejectingUnknownKeys()->rejectingMissingKeys();

        /** @Then an exception naming the unknown key is raised */
        $this->expectException(UnexpectedKey::class);
        $this->expectExceptionMessage('Unknown source key "extra"');

        /** @When an Amount is hydrated with an unknown key */
        $mapper->toObject(type: Amount::class, source: ['amount' => 5, 'currency' => 'BRL', 'extra' => 1]);
    }

    public function testToObjectWhenLayoutColumnOfOptionalPropertyIsAbsentThenItsDefaultIsApplied(): void
    {
        /** @Given a strict mapper with a Layout on Subscription */
        $mapper = Mapper::create()
            ->withMapping(type: Subscription::class, mapping: Layout::from(paths: []))
            ->rejectingMissingKeys();

        /** @When a Subscription is hydrated from a row with a single column */
        $subscription = $mapper->toObject(type: Subscription::class, source: ['plan' => 'pro']);

        /** @Then the defaults complete the object */
        self::assertEquals(new Subscription(plan: 'pro'), $subscription);
    }

    public function testToObjectWhenChildConstructorRedeclaresTheDefaultThenTheChildDefaultIsApplied(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an AnnualPlan is hydrated without its period, which its parent promotes with another default */
        $plan = $mapper->toObject(type: AnnualPlan::class, source: ['seats' => 3]);

        /** @Then the period holds the default of the constructor that builds the AnnualPlan */
        self::assertEquals(new AnnualPlan(seats: 3), $plan);
    }

    public function testToObjectWhenLayoutColumnIsAbsentAndMapperRejectsMissingKeysThenTheColumnIsNamed(): void
    {
        /** @Given a strict mapper with a Layout on Parcel */
        $mapper = Mapper::create()
            ->withMapping(type: Parcel::class, mapping: Layout::from(paths: []))
            ->rejectingMissingKeys();

        /** @Then an exception naming the missing columns is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Missing source key "addressCity, addressStreet" while mapping %s.';
        $this->expectExceptionMessage(sprintf($template, Parcel::class));

        /** @When a Parcel is hydrated from a row without the address columns */
        $mapper->toObject(type: Parcel::class, source: ['id' => 1]);
    }

    public function testToObjectWhenLayoutColumnOfDeclaredDefaultIsAbsentThenThePropertyDefaultIsApplied(): void
    {
        /** @Given a mapper with a Layout on Draft */
        $mapper = Mapper::create()->withMapping(type: Draft::class, mapping: Layout::from(paths: []));

        /** @When a Draft is hydrated from a row without its revision */
        $draft = $mapper->toObject(type: Draft::class, source: ['title' => 'Plan']);

        /** @Then the revision holds the default of the property */
        self::assertSame(1, $draft->revision);
    }

    public function testToObjectWhenChildConstructorOmitsAPromotedPropertyOfTheParentThenItsKeyIsRequired(): void
    {
        /** @Given a mapper that rejects missing keys */
        $mapper = Mapper::create()->rejectingMissingKeys();

        /** @Then an exception naming the missing key is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Missing source key "period" while mapping %s.';
        $this->expectExceptionMessage(sprintf($template, LifetimePlan::class));

        /** @When a LifetimePlan is hydrated without the period that its constructor sets on its own */
        $mapper->toObject(type: LifetimePlan::class, source: ['seats' => 3]);
    }

    public function testToObjectWhenOptionalKeysAreAbsentAndMapperRejectsMissingKeysThenDefaultsAreApplied(): void
    {
        /** @Given a mapper that rejects missing keys */
        $mapper = Mapper::create()->rejectingMissingKeys();

        /** @When a Subscription is hydrated from its only required key */
        $subscription = $mapper->toObject(type: Subscription::class, source: ['plan' => 'pro']);

        /** @Then the defaults complete the object */
        self::assertEquals(new Subscription(plan: 'pro'), $subscription);
    }

    public function testToObjectWhenNestedKeyIsAbsentAndMapperRejectsMissingKeysThenTheOwnerPropertyIsNamed(): void
    {
        /** @Given a mapper that rejects missing keys */
        $mapper = Mapper::create()->rejectingMissingKeys();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "amount" of %s: Missing source key "currency"';
        $this->expectExceptionMessage(sprintf($template, Order::class));

        /** @When an Order is hydrated with an incomplete Amount */
        $mapper->toObject(type: Order::class, source: ['amount' => ['amount' => 10]]);
    }

    public function testToObjectWhenRequiredKeyIsAbsentAndMapperRejectsMissingKeysThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper that rejects missing keys */
        $mapper = Mapper::create()->rejectingMissingKeys();

        /** @Then an exception naming the missing key is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Missing source key "plan" while mapping %s.';
        $this->expectExceptionMessage(sprintf($template, Subscription::class));

        /** @When a Subscription is hydrated without its plan */
        $mapper->toObject(type: Subscription::class, source: ['seats' => 9]);
    }
}
