<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use ArrayObject;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Fiber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Appointment;
use Test\TinyBlocks\Mapper\Models\Attachment;
use Test\TinyBlocks\Mapper\Models\Bicycle;
use Test\TinyBlocks\Mapper\Models\Currency;
use Test\TinyBlocks\Mapper\Models\Employee;
use Test\TinyBlocks\Mapper\Models\Filters;
use Test\TinyBlocks\Mapper\Models\Garage;
use Test\TinyBlocks\Mapper\Models\Marker;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\MemberIds;
use Test\TinyBlocks\Mapper\Models\Office;
use Test\TinyBlocks\Mapper\Models\Owner;
use Test\TinyBlocks\Mapper\Models\Rental;
use Test\TinyBlocks\Mapper\Models\Scalars;
use Test\TinyBlocks\Mapper\Models\Vertex;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Identity;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\InvalidValues;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Metadata\DescriptorFactory;
use TinyBlocks\Mapper\Internal\Serialization\GuardedWriter;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Structured;

final class CycleTest extends TestCase
{
    #[DataProvider('closedObjectsDataProvider')]
    public function testDescriptorWhenNoValueCanLeadBackToTheObjectThenItIsAcyclic(object $subject): void
    {
        /** @Given the descriptor of a class whose values are all closed */
        $descriptor = DescriptorFactory::build(type: $subject::class);

        /** @When a cycle through its values is searched */
        $isAcyclic = $descriptor->isAcyclic();

        /** @Then none is possible */
        self::assertTrue($isAcyclic);
    }

    #[DataProvider('cyclesDataProvider')]
    public function testToArrayWhenObjectContainsItselfThenUnmappableSourceIsRaised(Closure $close): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an object */
        $vertex = new Vertex();

        /** @And a value of it that leads back to it */
        $close($vertex);

        /** @Then an exception naming its class is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot write %s: it contains itself.';
        $this->expectExceptionMessage(sprintf($template, Vertex::class));

        /** @When the object is written */
        $mapper->toArray(source: $vertex);
    }

    #[DataProvider('openObjectsDataProvider')]
    public function testDescriptorWhenAValueCanLeadBackToTheObjectThenItIsNotAcyclic(object $subject): void
    {
        /** @Given the descriptor of a class that can hold any object */
        $descriptor = DescriptorFactory::build(type: $subject::class);

        /** @When a cycle through its values is searched */
        $isAcyclic = $descriptor->isAcyclic();

        /** @Then one is possible */
        self::assertFalse($isAcyclic);
    }

    public function testToArrayWhenAWrittenObjectComesToContainItselfThenTheWritingStops(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an object that counts the times that its name is read */
        $vertex = new Vertex();

        /** @And its first writing */
        $mapper->toArray(source: $vertex);

        /** @And a value of it that leads back to it */
        $vertex->next = $vertex;

        try {
            /** @When the object is written again */
            $mapper->toArray(source: $vertex);
        } catch (UnmappableSource) {
            /** @Then the writing stopped as soon as the ancestors were compared */
            self::assertSame(34, $vertex->visits);
        }
    }

    public function testToArrayWhenMappedObjectContainsItselfThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with a mapping for the class */
        $mapper = Mapper::create()->withMapping(type: Vertex::class, mapping: Structured::create());

        /** @And an object */
        $vertex = new Vertex();

        /** @And a value of it that leads back to it */
        $vertex->next = $vertex;

        /** @Then an exception naming its class is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot write %s: it contains itself.';
        $this->expectExceptionMessage(sprintf($template, Vertex::class));

        /** @When the object is written */
        $mapper->toArray(source: $vertex);
    }

    public function testToArrayWhenTwoFibersWriteTheSameDeepObjectThenBothFinishTheirWork(): void
    {
        /** @Given a mapper that suspends the running fiber when it writes a member */
        $mapper = Mapper::create()->withMapping(type: MemberId::class, mapping: Codec::from(
            decode: static fn(string $value): MemberId => new MemberId(value: $value),
            encode: static fn(MemberId $memberId): mixed => Fiber::suspend($memberId->value())
        ));

        /** @And the end of a chain */
        $end = new Vertex();

        /** @And a member that it holds */
        $end->payload = new MemberId(value: 'm-1');

        /** @And a chain that is deep enough for its ancestors to be compared */
        $first = Vertex::chain(end: $end, length: 40);

        /** @And a fiber that writes the chain */
        $fiber = new Fiber(static fn(): array => $mapper->toArray(source: $first));

        /** @And its member already reached */
        $fiber->start();

        /** @And another fiber that writes the same chain */
        $other = new Fiber(static fn(): array => $mapper->toArray(source: $first));

        /** @And its member already reached */
        $other->start();

        /** @And the first fiber finished */
        $fiber->resume('m-1');

        /** @When the other fiber finishes */
        $other->resume('m-1');

        /** @Then both have the whole chain */
        self::assertSame($fiber->getReturn(), $other->getReturn());
    }

    public function testWriterWhenClassHasNoMappingThenOnlyTheOpenOneComparesItsAncestors(): void
    {
        /** @Given an engine without mappings */
        $engine = Engine::identity();

        /** @When the writers of a closed class and of a class that holds itself are chosen */
        $closed = $engine->writerOf(type: Owner::class);
        $open = $engine->writerOf(type: Employee::class);

        /** @Then the closed one is written directly */
        self::assertNotInstanceOf(GuardedWriter::class, $closed);

        /** @And the open one compares its ancestors */
        self::assertInstanceOf(GuardedWriter::class, $open);
    }

    public function testToArrayWhenDeepObjectAppearsTwiceWithoutACycleThenItIsWrittenTwice(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an object */
        $leaf = new Vertex();

        /** @And the end of a chain */
        $end = new Vertex();

        /** @And the object that it holds twice */
        $end->edges = [$leaf, $leaf];

        /** @When a chain that is deep enough for its ancestors to be compared is written */
        $array = $mapper->toArray(source: Vertex::chain(end: $end, length: 40));

        /** @Then every object of the chain is present, and the one at the end is present twice */
        self::assertSame(42, substr_count(json_encode($array), '"name"'));
    }

    public function testWriterWhenClassHasAMappingThenOnlyTheScalarOneIsWrittenWithoutComparing(): void
    {
        /** @Given an engine with a Codec for one class and a Structured for another */
        $engine = new Engine(
            mappings: [
                Owner::class    => Structured::create(),
                MemberId::class => Codec::from(
                    decode: static fn(string $value): MemberId => new MemberId(value: $value),
                    encode: static fn(MemberId $memberId): string => $memberId->value()
                )
            ],
            strategy: Identity::create(),
            keyPolicy: KeyPolicy::lenient(),
            invalidValues: InvalidValues::FORWARD
        );

        /** @When their writers are chosen */
        $scalar = $engine->writerOf(type: MemberId::class);
        $structured = $engine->writerOf(type: Owner::class);

        /** @Then the scalar one is written directly */
        self::assertNotInstanceOf(GuardedWriter::class, $scalar);

        /** @And the other one compares its ancestors */
        self::assertInstanceOf(GuardedWriter::class, $structured);
    }

    public static function cyclesDataProvider(): array
    {
        return [
            'property'          => [static fn(Vertex $vertex): Vertex => $vertex->next = $vertex],
            'collection'        => [
                static fn(Vertex $vertex): ArrayObject => $vertex->payload = new ArrayObject([$vertex])
            ],
            'another object'    => [
                static fn(Vertex $vertex): Vertex => $vertex->next = Vertex::chain(end: $vertex, length: 2)
            ],
            'element of a list' => [static fn(Vertex $vertex): array => $vertex->edges = [$vertex]],
            'untyped wrapper'   => [
                static fn(Vertex $vertex): Attachment => $vertex->payload = new Attachment(content: $vertex)
            ],
            'dynamic property'  => [
                static fn(Vertex $vertex): stdClass => $vertex->payload = (object) ['owner' => $vertex]
            ]
        ];
    }

    public static function openObjectsDataProvider(): array
    {
        return [
            'its own class'        => [new Employee(name: 'ada', manager: null)],
            'single array'         => [new Filters(values: [])],
            'single mixed'         => [new Attachment(content: null)],
            'object without class' => [new stdClass()],
            'dynamic properties'   => [new Marker(id: 7)],
            'collection'           => [MemberIds::createFrom(elements: [])],
            'union with an array'  => [new Rental()],
            'class with subclass'  => [new Garage(name: 'main', bicycle: new Bicycle(gears: 3))]
        ];
    }

    public static function closedObjectsDataProvider(): array
    {
        return [
            'enum'           => [Currency::BRL],
            'scalars'        => [new Scalars(count: 1, label: 'a', ratio: 1.5, active: true)],
            'single scalar'  => [new MemberId(value: 'm-1')],
            'enum property'  => [new Amount(amount: 1, currency: Currency::BRL)],
            'native texts'   => [new Office(city: 'Recife', zone: new DateTimeZone('UTC'))],
            'final class'    => [new Owner(name: 'ada', memberId: new MemberId(value: 'm-1'))],
            'date interface' => [new Appointment(title: 'call', startAt: new DateTimeImmutable('2024-01-02'))]
        ];
    }
}
