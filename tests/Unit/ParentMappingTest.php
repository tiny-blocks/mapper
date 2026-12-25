<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Badge;
use Test\TinyBlocks\Mapper\Models\GoldBadge;
use Test\TinyBlocks\Mapper\Models\Notice;
use Test\TinyBlocks\Mapper\Models\PaymentMethod;
use Test\TinyBlocks\Mapper\Models\Pix;
use Test\TinyBlocks\Mapper\Models\SealedEnvelope;
use Test\TinyBlocks\Mapper\Models\Truck;
use Test\TinyBlocks\Mapper\Models\Vehicle;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Structured;
use TinyBlocks\Mapper\Subtype;

final class ParentMappingTest extends TestCase
{
    public function testToArrayWhenASubtypeExtendsAnotherThenTheExactClassIsWritten(): void
    {
        /** @Given a mapper whose Subtype lists a class before its child */
        $mapper = Mapper::create()->withMapping(
            type: Vehicle::class,
            mapping: Subtype::by(field: 'kind', types: [Vehicle::class, Truck::class])
        );

        /** @When the child is serialized */
        $row = $mapper->toArray(source: new Truck(axles: 6, plate: 'abc'));

        /** @Then the discriminator is the one of the child */
        self::assertSame(['axles' => 6, 'plate' => 'abc', 'kind' => 'truck'], $row);
    }

    public function testToObjectWhenConcreteDeclaresTheDiscriminatorThenItsValueIsRead(): void
    {
        /** @Given a mapper with a Subtype on a type that declares the discriminator */
        $mapper = Mapper::create()->withMapping(
            type: Notice::class,
            mapping: Subtype::by(field: 'type', types: [Notice::class])
        );

        /** @When a Notice is hydrated */
        $notice = $mapper->toObject(type: Notice::class, source: ['type' => 'notice', 'body' => 'Hello']);

        /** @Then the property holds the discriminator */
        self::assertSame('notice', $notice->type);
    }

    public function testToObjectWhenDiscriminatorIsAListThenUnknownSubtypeNamesItsType(): void
    {
        /** @Given a mapper with a Subtype on PaymentMethod */
        $mapper = Mapper::create()->withMapping(
            type: PaymentMethod::class,
            mapping: Subtype::by(field: 'type', types: [Pix::class])
        );

        /** @Then an exception describing the received type is raised */
        $this->expectException(UnknownSubtype::class);
        $this->expectExceptionMessage('No subtype case matches value "array" for field "type".');

        /** @When a source with a list as discriminator is hydrated */
        $mapper->toObject(type: PaymentMethod::class, source: ['type' => ['pix']]);
    }

    public function testToArrayWhenAnUnlistedChildIsSerializedThenItsListedParentIsWritten(): void
    {
        /** @Given a mapper whose Subtype lists only the parent */
        $mapper = Mapper::create()->withMapping(
            type: Vehicle::class,
            mapping: Subtype::by(field: 'kind', types: [Vehicle::class])
        );

        /** @When the child is serialized */
        $row = $mapper->toArray(source: new Truck(axles: 6, plate: 'abc'));

        /** @Then the discriminator is the one of the parent */
        self::assertSame('vehicle', $row['kind']);
    }

    public function testToArrayWhenLayoutIsRegisteredForTheParentThenEveryPropertyIsWritten(): void
    {
        /** @Given a mapper with a Layout registered for Vehicle */
        $mapper = Mapper::create()->withMapping(type: Vehicle::class, mapping: Layout::from(paths: []));

        /** @When a Truck is serialized */
        $row = $mapper->toArray(source: new Truck(axles: 6, plate: 'abc'));

        /** @Then the row holds the property of the child too */
        self::assertSame(['axles' => 6, 'plate' => 'abc'], $row);
    }

    public function testToObjectWhenLayoutIsRegisteredForTheParentThenTheRequestedClassIsBuilt(): void
    {
        /** @Given a mapper with the mapping registered for Vehicle */
        $mapper = Mapper::create()->withMapping(type: Vehicle::class, mapping: Layout::from(paths: []));

        /** @When a Truck is requested */
        $vehicle = $mapper->toObject(type: Truck::class, source: ['plate' => 'abc', 'axles' => 6]);

        /** @Then the Truck is built with its own properties */
        self::assertEquals(new Truck(axles: 6, plate: 'abc'), $vehicle);
    }

    public function testToObjectWhenDiscriminatorIsGivenAndMapperIsStrictThenTheConcreteIsBuilt(): void
    {
        /** @Given a strict mapper with a Subtype on PaymentMethod */
        $mapper = Mapper::create()
            ->withMapping(type: PaymentMethod::class, mapping: Subtype::by(field: 'type', types: [Pix::class]))
            ->rejectingUnknownKeys();

        /** @When a Pix is hydrated from a source with its discriminator */
        $method = $mapper->toObject(type: PaymentMethod::class, source: ['type' => 'pix', 'payerId' => 'alice']);

        /** @Then the concrete Pix is returned */
        self::assertEquals(new Pix(payerId: 'alice'), $method);
    }

    public function testToObjectWhenFactoryIsRegisteredForTheParentThenTheRequestedClassIsBuilt(): void
    {
        /** @Given a mapper with a factory registered for Badge */
        $mapper = Mapper::create()->withMapping(type: Badge::class, mapping: FactoryMethod::using(method: 'of'));

        /** @When a GoldBadge is requested */
        $badge = $mapper->toObject(type: GoldBadge::class, source: 'vip');

        /** @Then the GoldBadge is built through the inherited factory */
        self::assertEquals(GoldBadge::of(label: 'vip'), $badge);
    }

    public function testToObjectWhenParentHasAPrivatePropertyOfTheSameNameThenTheChildOneIsFilled(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a child that repeats a private property of its parent is hydrated */
        $envelope = $mapper->toObject(type: SealedEnvelope::class, source: ['stamp' => 'x']);

        /** @Then the property of the child holds the value */
        self::assertSame('x', $envelope->innerStamp());
    }

    public function testToObjectWhenStructuredIsRegisteredForTheParentThenTheRequestedClassIsBuilt(): void
    {
        /** @Given a mapper with the mapping registered for Vehicle */
        $mapper = Mapper::create()->withMapping(type: Vehicle::class, mapping: Structured::create());

        /** @When a Truck is requested */
        $vehicle = $mapper->toObject(type: Truck::class, source: ['plate' => 'abc', 'axles' => 6]);

        /** @Then the Truck is built with its own properties */
        self::assertEquals(new Truck(axles: 6, plate: 'abc'), $vehicle);
    }

    public function testToObjectWhenSubtypeSourceHasUnknownKeyAndMapperIsStrictThenUnexpectedKeyIsRaised(): void
    {
        /** @Given a strict mapper with a Subtype on PaymentMethod */
        $mapper = Mapper::create()
            ->withMapping(type: PaymentMethod::class, mapping: Subtype::by(field: 'type', types: [Pix::class]))
            ->rejectingUnknownKeys();

        /** @Then an exception naming the unknown key is raised */
        $this->expectException(UnexpectedKey::class);
        $this->expectExceptionMessage('Unknown source key "extra"');

        /** @When a Pix is hydrated from a source with another key */
        $mapper->toObject(
            type: PaymentMethod::class,
            source: ['type' => 'pix', 'payerId' => 'alice', 'extra' => 1]
        );
    }
}
