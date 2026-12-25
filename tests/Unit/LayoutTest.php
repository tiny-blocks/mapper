<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Basket;
use Test\TinyBlocks\Mapper\Models\Camera;
use Test\TinyBlocks\Mapper\Models\Currency;
use Test\TinyBlocks\Mapper\Models\Employee;
use Test\TinyBlocks\Mapper\Models\Invoice;
use Test\TinyBlocks\Mapper\Models\LineItem;
use Test\TinyBlocks\Mapper\Models\Parcel;
use Test\TinyBlocks\Mapper\Models\Question;
use Test\TinyBlocks\Mapper\Models\Quiz;
use Test\TinyBlocks\Mapper\Models\Rectangle;
use Test\TinyBlocks\Mapper\Models\Reference;
use Test\TinyBlocks\Mapper\Models\Refund;
use Test\TinyBlocks\Mapper\Models\Scalars;
use Test\TinyBlocks\Mapper\Models\Studio;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Exceptions\RecursiveLayout;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\JsonColumn;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;

final class LayoutTest extends TestCase
{
    public function testToArrayWhenJsonColumnIsNullThenTheColumnIsNull(): void
    {
        /** @Given a mapper with a JSON column for the address */
        $mapper = Mapper::create()->withMapping(
            type: Parcel::class,
            mapping: Layout::from(paths: ['address' => new JsonColumn(column: 'address')])
        );

        /** @When a Parcel without an address is serialized */
        $row = $mapper->toArray(source: new Parcel(id: 1, address: null));

        /** @Then the column holds null instead of the JSON text */
        self::assertSame(['id' => 1, 'address' => null], $row);
    }

    public function testToArrayWhenOmittingAFieldThenItsColumnIsAbsent(): void
    {
        /** @Given a mapper with a Layout on Studio */
        $mapper = Mapper::create()->withMapping(type: Studio::class, mapping: Layout::from(paths: []));

        /** @When a Studio is serialized omitting its tag */
        $row = $mapper->toArray(
            source: new Studio(tag: 'studio-a', mainCamera: new Camera(shotCount: 7, serialNumber: 'sn-1')),
            configuration: Configuration::default()->omitting('tag')
        );

        /** @Then the other columns remain */
        self::assertSame(['mainCameraShotCount' => 7, 'mainCameraSerialNumber' => 'sn-1'], $row);
    }

    public function testToArrayWhenOmittingNullsThenNullColumnsAreOmitted(): void
    {
        /** @Given a mapper with a Layout on Parcel */
        $mapper = Mapper::create()->withMapping(type: Parcel::class, mapping: Layout::from(paths: []));

        /** @When a Parcel without an address is serialized omitting nulls */
        $row = $mapper->toArray(
            source: new Parcel(id: 1, address: null),
            configuration: Configuration::default()->omittingNulls()
        );

        /** @Then only the columns with a value remain */
        self::assertSame(['id' => 1], $row);
    }

    public function testToArrayWhenNestedObjectIsNullThenEveryColumnIsNull(): void
    {
        /** @Given a mapper with a Layout on Parcel */
        $mapper = Mapper::create()->withMapping(type: Parcel::class, mapping: Layout::from(paths: []));

        /** @When a Parcel without an address is serialized */
        $row = $mapper->toArray(source: new Parcel(id: 1, address: null));

        /** @Then each address column is null */
        self::assertSame(['id' => 1, 'addressCity' => null, 'addressStreet' => null], $row);
    }

    public function testToArrayWhenNestedTypeHasACodecThenItTakesOneColumn(): void
    {
        /** @Given a Codec that reduces an Amount to text */
        $codec = Codec::from(
            decode: static fn(string $cents): Amount => new Amount(amount: (int) $cents, currency: Currency::BRL),
            encode: static fn(Amount $amount): string => sprintf('%d', $amount->amount)
        );

        /** @And a mapper with the Codec and a Layout on Refund */
        $mapper = Mapper::create()
            ->withMapping(type: Amount::class, mapping: $codec)
            ->withMapping(type: Refund::class, mapping: Layout::from(paths: []));

        /** @When a Refund is serialized */
        $row = $mapper->toArray(
            source: new Refund(amount: new Amount(amount: 100, currency: Currency::BRL), reference: 'r-1')
        );

        /** @Then the amount takes one column in its scalar form */
        self::assertSame(['amount' => '100', 'reference' => 'r-1'], $row);
    }

    public function testToArrayWhenOmittingANestedFieldThenItsColumnIsAbsent(): void
    {
        /** @Given a mapper with a Layout on Studio */
        $mapper = Mapper::create()->withMapping(type: Studio::class, mapping: Layout::from(paths: []));

        /** @When a Studio is serialized omitting the serial number of its camera */
        $row = $mapper->toArray(
            source: new Studio(tag: 'studio-a', mainCamera: new Camera(shotCount: 7, serialNumber: 'sn-1')),
            configuration: Configuration::default()->omitting('serialNumber')
        );

        /** @Then the column of the nested field is absent */
        self::assertSame(['tag' => 'studio-a', 'mainCameraShotCount' => 7], $row);
    }

    public function testToObjectWhenOneNestedColumnIsNullThenThePropertyIsNamed(): void
    {
        /** @Given a mapper with a Layout on Parcel */
        $mapper = Mapper::create()->withMapping(type: Parcel::class, mapping: Layout::from(paths: []));

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "address" of %s: Cannot map property "city" of';
        $this->expectExceptionMessage(sprintf($template, Parcel::class));

        /** @When a Parcel is hydrated from a row with half an address */
        $mapper->toObject(
            type: Parcel::class,
            source: ['id' => 1, 'addressCity' => null, 'addressStreet' => 'Av. Paulista']
        );
    }

    public function testToPropertiesWhenEveryNestedColumnIsNullThenPropertyIsNull(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Parcel row whose address columns are null is resolved into properties */
        $properties = $mapper->toProperties(
            type: Parcel::class,
            paths: [],
            source: ['id' => 1, 'addressCity' => null, 'addressStreet' => null]
        );

        /** @Then the address is present with a null value */
        self::assertSame(['id' => 1, 'address' => null], $properties);
    }

    public function testToObjectWhenEveryNestedColumnIsNullThenNullablePropertyIsNull(): void
    {
        /** @Given a mapper with a Layout on Parcel */
        $mapper = Mapper::create()->withMapping(type: Parcel::class, mapping: Layout::from(paths: []));

        /** @When a Parcel is hydrated from a row whose address columns are null */
        $parcel = $mapper->toObject(
            type: Parcel::class,
            source: ['id' => 1, 'addressCity' => null, 'addressStreet' => null]
        );

        /** @Then the address is null */
        self::assertNull($parcel->address);
    }

    public function testToArrayWhenLayoutIsSharedByMappersThenEachHonorsItsOwnMappings(): void
    {
        /** @Given a Layout */
        $layout = Layout::from(paths: []);

        /** @And a mapper using it for Refund */
        $mapper = Mapper::create()->withMapping(type: Refund::class, mapping: $layout);

        /** @And a copy of the mapper with a Codec for Amount */
        $derived = $mapper->withMapping(type: Amount::class, mapping: Codec::from(
            decode: static fn(int $cents): Amount => new Amount(amount: $cents, currency: Currency::BRL),
            encode: static fn(Amount $amount): int => $amount->amount
        ));

        /** @And a refund */
        $refund = new Refund(amount: new Amount(amount: 100, currency: Currency::BRL), reference: 'r-1');

        /** @And its row under the first mapper */
        $row = $mapper->toArray(source: $refund);

        /** @When the refund is serialized by the copy */
        $derivedRow = $derived->toArray(source: $refund);

        /** @Then the copy writes the amount in its scalar form */
        self::assertSame(['amount' => 100, 'reference' => 'r-1'], $derivedRow);

        /** @And the first mapper had expanded it */
        self::assertSame(['amountAmount' => 100, 'amountCurrency' => 'BRL', 'reference' => 'r-1'], $row);
    }

    public function testToObjectWhenNestedTypeHasAFactoryThenItsColumnsAreStillDerived(): void
    {
        /** @Given a mapper with a factory for the nested Range and a Layout on its owner */
        $mapper = Mapper::create()
            ->withMapping(type: LineItem::class, mapping: FactoryMethod::using(method: 'of'))
            ->withMapping(type: Basket::class, mapping: Layout::from(paths: []));

        /** @When a Basket is hydrated from a flat row */
        $basket = $mapper->toObject(type: Basket::class, source: [
            'owner'                  => 'Alice',
            'lineItemAmountAmount'   => 10,
            'lineItemAmountCurrency' => 'BRL',
            'lineItemReference'      => 'r-1'
        ]);

        /** @Then the nested type is built through its factory */
        self::assertSame('R-1', $basket->lineItem->reference());
    }

    public function testToArrayWhenScalarCodecTypeHasManyPropertiesThenItTakesOneColumn(): void
    {
        /** @Given a mapper with a Layout on Invoice */
        $mapper = Mapper::create()->withMapping(type: Invoice::class, mapping: Layout::from(paths: []));

        /** @When an Invoice is serialized */
        $row = $mapper->toArray(source: new Invoice(id: 'i-1', reference: Reference::fromText(value: 'r-1')));

        /** @Then the reference takes one column in its scalar form */
        self::assertSame(['id' => 'i-1', 'reference' => 'r-1'], $row);
    }

    public function testToObjectAndToArrayWhenPropertyIsComputedThenRoundTripIsLossless(): void
    {
        /** @Given a strict mapper with a Layout on Rectangle */
        $mapper = Mapper::create()
            ->withMapping(type: Rectangle::class, mapping: Layout::from(paths: []))
            ->rejectingMissingKeys();

        /** @And a rectangle */
        $original = new Rectangle(width: 2, height: 3);

        /** @When the rectangle is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: Rectangle::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt rectangle equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectWhenEveryNestedColumnIsAbsentThenNullablePropertyIsNull(): void
    {
        /** @Given a mapper with a Layout on Parcel */
        $mapper = Mapper::create()->withMapping(type: Parcel::class, mapping: Layout::from(paths: []));

        /** @When a Parcel is hydrated from a row without address columns */
        $parcel = $mapper->toObject(type: Parcel::class, source: ['id' => 1]);

        /** @Then the address is null */
        self::assertNull($parcel->address);
    }

    public function testToObjectWhenJsonColumnIsKnownAndMapperIsStrictThenObjectIsBuilt(): void
    {
        /** @Given a strict mapper with a JSON column on Parcel */
        $mapper = Mapper::create()
            ->withMapping(
                type: Parcel::class,
                mapping: Layout::from(paths: ['address' => new JsonColumn(column: 'address')])
            )
            ->rejectingUnknownKeys();

        /** @When a Parcel is hydrated from its own columns */
        $parcel = $mapper->toObject(type: Parcel::class, source: ['id' => 1, 'address' => null]);

        /** @Then the object is built */
        self::assertEquals(new Parcel(id: 1, address: null), $parcel);
    }

    public function testToArrayWhenJsonColumnIsNullAndOmittingNullsThenTheColumnIsAbsent(): void
    {
        /** @Given a mapper with a JSON column for the address */
        $mapper = Mapper::create()->withMapping(
            type: Parcel::class,
            mapping: Layout::from(paths: ['address' => new JsonColumn(column: 'address')])
        );

        /** @When a Parcel without an address is serialized omitting nulls */
        $row = $mapper->toArray(
            source: new Parcel(id: 1, address: null),
            configuration: Configuration::default()->omittingNulls()
        );

        /** @Then the column is absent */
        self::assertSame(['id' => 1], $row);
    }

    public function testToObjectWhenTheRepeatedTypeIsNotTheRootThenRecursiveLayoutIsRaised(): void
    {
        /** @Given a mapper with a Layout on a type that holds a recursive one */
        $mapper = Mapper::create()->withMapping(type: Quiz::class, mapping: Layout::from(paths: []));

        /** @Then an exception naming the path is raised */
        $this->expectException(RecursiveLayout::class);
        $template = 'Layout path "question.answer.question" leads back to %s.';
        $this->expectExceptionMessage(sprintf($template, Question::class));

        /** @When a Quiz is hydrated */
        $mapper->toObject(type: Quiz::class, source: []);
    }

    public function testToObjectWhenLayoutExpandsATypeIntoItselfThenRecursiveLayoutIsRaised(): void
    {
        /** @Given a mapper with a Layout on Employee */
        $mapper = Mapper::create()->withMapping(type: Employee::class, mapping: Layout::from(paths: []));

        /** @Then an exception naming the path is raised */
        $this->expectException(RecursiveLayout::class);
        $template = 'Layout path "manager" leads back to %s.';
        $this->expectExceptionMessage(sprintf($template, Employee::class));

        /** @When an Employee is hydrated */
        $mapper->toObject(type: Employee::class, source: ['name' => 'Alice']);
    }

    public function testToObjectWhenRequiredNestedColumnsAreNullThenTheInnerPropertyIsNamed(): void
    {
        /** @Given a mapper with a Layout on Studio */
        $mapper = Mapper::create()->withMapping(type: Studio::class, mapping: Layout::from(paths: []));

        /** @Then an exception naming the inner property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "mainCamera" of %s: Cannot map property "shotCount" of';
        $this->expectExceptionMessage(sprintf($template, Studio::class));

        /** @When a Studio is hydrated from a row whose camera columns are null */
        $mapper->toObject(
            type: Studio::class,
            source: ['tag' => 'studio-a', 'mainCameraShotCount' => null, 'mainCameraSerialNumber' => null]
        );
    }

    public function testToObjectWhenRowHasOnlyKnownColumnsAndMapperIsStrictThenObjectIsBuilt(): void
    {
        /** @Given a strict mapper with a Layout on Studio */
        $mapper = Mapper::create()
            ->withMapping(type: Studio::class, mapping: Layout::from(paths: []))
            ->rejectingUnknownKeys();

        /** @When a Studio is hydrated from its own columns */
        $studio = $mapper->toObject(
            type: Studio::class,
            source: ['tag' => 'studio-a', 'mainCameraShotCount' => 7, 'mainCameraSerialNumber' => 'sn-1']
        );

        /** @Then the graph is built */
        self::assertEquals(
            new Studio(tag: 'studio-a', mainCamera: new Camera(shotCount: 7, serialNumber: 'sn-1')),
            $studio
        );
    }

    public function testToObjectAndToArrayWhenRecursivePathIsAJsonColumnThenRoundTripIsLossless(): void
    {
        /** @Given a mapper with a JSON column for the manager */
        $mapper = Mapper::create()->withMapping(
            type: Employee::class,
            mapping: Layout::from(paths: ['manager' => new JsonColumn(column: 'manager')])
        );

        /** @And an employee with a manager */
        $original = new Employee(name: 'Alice', manager: new Employee(name: 'Bob', manager: null));

        /** @When the employee is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: Employee::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt employee equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectAndToArrayWhenLayoutCoversEveryScalarTypeThenRoundTripIsLossless(): void
    {
        /** @Given a mapper with a Layout on Scalars */
        $mapper = Mapper::create()->withMapping(
            type: Scalars::class,
            mapping: Layout::from(paths: ['active' => 'is_active'])
        );

        /** @And an object holding one value of each scalar type */
        $original = new Scalars(count: 7, label: 'x', ratio: 1.5, active: true);

        /** @When the object is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: Scalars::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt object equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectWhenRowHasUnknownColumnAndMapperIsStrictThenUnexpectedKeyIsRaised(): void
    {
        /** @Given a strict mapper with a Layout on Studio */
        $mapper = Mapper::create()
            ->withMapping(type: Studio::class, mapping: Layout::from(paths: []))
            ->rejectingUnknownKeys();

        /** @Then an exception naming the unknown column is raised */
        $this->expectException(UnexpectedKey::class);
        $template = 'Unknown source key "zone" while mapping %s.';
        $this->expectExceptionMessage(sprintf($template, Studio::class));

        /** @When a Studio is hydrated from a row with an extra column */
        $mapper->toObject(
            type: Studio::class,
            source: ['tag' => 'a', 'mainCameraShotCount' => 7, 'mainCameraSerialNumber' => 'sn-1', 'zone' => 'z']
        );
    }

    public function testToObjectAndToArrayWhenScalarCodecTypeHasManyPropertiesThenRoundTripIsLossless(): void
    {
        /** @Given a mapper with a Layout on Invoice */
        $mapper = Mapper::create()->withMapping(type: Invoice::class, mapping: Layout::from(paths: []));

        /** @And an invoice holding a self-describing reference */
        $original = new Invoice(id: 'i-1', reference: Reference::fromText(value: 'r-1'));

        /** @When the invoice is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: Invoice::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt invoice equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectWhenLayoutReachesTheRepeatedTypeThroughAnotherThenRecursiveLayoutIsRaised(): void
    {
        /** @Given a mapper with a Layout on Question */
        $mapper = Mapper::create()->withMapping(type: Question::class, mapping: Layout::from(paths: []));

        /** @Then an exception naming the path is raised */
        $this->expectException(RecursiveLayout::class);
        $template = 'Layout path "answer.question" leads back to %s.';
        $this->expectExceptionMessage(sprintf($template, Question::class));

        /** @When a Question is hydrated */
        $mapper->toObject(type: Question::class, source: []);
    }
}
