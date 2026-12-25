<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use Countable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Bid;
use Test\TinyBlocks\Mapper\Models\CalendarEvent;
use Test\TinyBlocks\Mapper\Models\LineItem;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\Moment;
use Test\TinyBlocks\Mapper\Models\Mood;
use Test\TinyBlocks\Mapper\Models\Order;
use Test\TinyBlocks\Mapper\Models\Owner;
use Test\TinyBlocks\Mapper\Models\PaymentMethod;
use Test\TinyBlocks\Mapper\Models\Priority;
use Test\TinyBlocks\Mapper\Models\Scalars;
use Test\TinyBlocks\Mapper\Models\Task;
use Test\TinyBlocks\Mapper\Models\Tender;
use Test\TinyBlocks\Mapper\Models\Tenders;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\JsonColumn;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;
use TypeError;

final class InvalidSourceTest extends TestCase
{
    public function testToObjectWhenDateEndsTheDayAtMidnightThenItIsRead(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Moment is hydrated with the ISO 8601 end of a day */
        $moment = $mapper->toObject(type: Moment::class, source: ['at' => '2024-01-31T24:00:00+00:00']);

        /** @Then the first instant of the next day is read */
        self::assertSame('2024-02-01T00:00:00+00:00', $moment->at->format(DATE_ATOM));
    }

    public function testToObjectWhenNumberFeedsABooleanThenItsTruthIsRead(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Scalars is hydrated with a number for its boolean */
        $scalars = $mapper->toObject(
            type: Scalars::class,
            source: ['count' => 1, 'label' => 'x', 'ratio' => 1.5, 'active' => 5]
        );

        /** @Then the boolean is true */
        self::assertTrue($scalars->active);
    }

    #[DataProvider('booleanTextsDataProvider')]
    public function testToObjectWhenBooleanTextIsGivenThenItsMeaningIsKept(string $text, bool $expected): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Scalars is hydrated with the text */
        $scalars = $mapper->toObject(
            type: Scalars::class,
            source: ['count' => 1, 'label' => 'x', 'ratio' => 1.5, 'active' => $text]
        );

        /** @Then the property holds the boolean the text stands for */
        self::assertSame($expected, $scalars->active);
    }

    public function testToObjectWhenCodecRefusesTheSourceThenTheTypeIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the type is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map the source to %s: "EUR" is not a valid backing value for enum';
        $this->expectExceptionMessage(sprintf($template, Tender::class));

        /** @When a Tender is hydrated with an unknown currency */
        $mapper->toObject(type: Tender::class, source: '10 EUR');
    }

    public function testToObjectWhenDateIsAnArrayThenTheReceivedTypeIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the received type is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "at" of %s: Cannot build DateTimeImmutable from value of type array.';
        $this->expectExceptionMessage(sprintf($template, Moment::class));

        /** @When a Moment is hydrated with an array */
        $mapper->toObject(type: Moment::class, source: ['at' => []]);
    }

    public function testToObjectWhenTextFeedsAnIntegerThenThePropertyIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot map property "amount" of Test\\TinyBlocks\\Mapper\\Models\\Amount: ');

        /** @When an Amount is hydrated with text for its integer */
        $mapper->toObject(type: Amount::class, source: ['amount' => 'abc', 'currency' => 'BRL']);
    }

    public function testToPropertiesWhenValueIsInvalidThenThePropertyIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot map property "currency" of Test\\TinyBlocks\\Mapper\\Models\\Amount: ');

        /** @When an Amount row with an unknown currency is resolved into properties */
        $mapper->toProperties(type: Amount::class, paths: [], source: ['currency' => 'EUR']);
    }

    #[DataProvider('integralNumbersDataProvider')]
    public function testToObjectWhenIntegralNumberIsGivenThenTheIntegerIsRead(mixed $number): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an Amount is hydrated with the number */
        $amount = $mapper->toObject(type: Amount::class, source: ['amount' => $number, 'currency' => 'BRL']);

        /** @Then the property holds the integer */
        self::assertSame(12, $amount->amount);
    }

    public function testToObjectWhenJsonColumnIsMalformedThenTheColumnIsNamed(): void
    {
        /** @Given a mapper with a JSON column for the member id */
        $mapper = Mapper::create()->withMapping(
            type: Owner::class,
            mapping: Layout::from(paths: ['memberId' => new JsonColumn(column: 'member')])
        );

        /** @Then an exception naming the column is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot read column "member": Cannot decode JSON source: Syntax error.');

        /** @When an Owner is hydrated from a row with malformed JSON */
        $mapper->toObject(type: Owner::class, source: ['name' => 'Alice', 'member' => '{oops']);
    }

    public function testToObjectWhenCodecRefusesAnElementThenTheElementIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the element is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map element "1" of %s: "EUR" is not a valid backing value for enum';
        $this->expectExceptionMessage(sprintf($template, Tenders::class));

        /** @When a collection is hydrated with an unknown currency */
        $mapper->toObject(type: Tenders::class, source: ['10 BRL', '10 EUR']);
    }

    public function testToObjectWhenCodecRefusesAPropertyThenThePropertyIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "tender" of %s: "EUR" is not a valid backing value for enum';
        $this->expectExceptionMessage(sprintf($template, Bid::class));

        /** @When a Bid is hydrated with an unknown currency */
        $mapper->toObject(type: Bid::class, source: ['bidder' => 'alice', 'tender' => '10 EUR']);
    }

    public function testToObjectWhenInvalidPropertyIsReportedThenTheCauseIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an Amount is hydrated with text for its integer */
        try {
            $mapper->toObject(type: Amount::class, source: ['amount' => 'abc']);
            self::fail('UnmappableSource was expected.');
        } catch (UnmappableSource $failure) {
            /** @Then the native failure is available as the previous exception */
            self::assertInstanceOf(TypeError::class, $failure->getPrevious());
        }
    }

    public function testToObjectWhenNullFeedsATextPropertyThenThePropertyIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot map property "name" of Test\\TinyBlocks\\Mapper\\Models\\Owner: ');

        /** @When an Owner is hydrated with a null name */
        $mapper->toObject(type: Owner::class, source: ['name' => null, 'memberId' => 'm-1']);
    }

    public function testToObjectWhenTypeDoesNotExistThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the type is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot build an instance of Missing: it is not a class.');

        /** @When a type that does not exist is requested */
        $mapper->toObject(type: 'Missing', source: ['id' => 1]);
    }

    public function testToObjectWhenTypeIsAGeneratorThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the type is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot build an instance of Generator: Class Generator is an internal class');

        /** @When a class that only the engine can build is requested */
        $mapper->toObject(type: Generator::class, source: []);
    }

    public function testToObjectWhenTextStartsWithAFractionThenThePropertyIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "count" of %s: Cannot assign string to property';
        $this->expectExceptionMessage(sprintf($template, Scalars::class));

        /** @When a Scalars is hydrated with text that is not a number */
        $mapper->toObject(
            type: Scalars::class,
            source: ['count' => '1.5kg', 'label' => 'x', 'ratio' => 1.5, 'active' => true]
        );
    }

    public function testToObjectWhenTypeIsAnInterfaceThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing the interface is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot build an instance of Countable: it is not a class.');

        /** @When an interface without a mapping is requested */
        $mapper->toObject(type: Countable::class, source: ['count' => 1]);
    }

    public function testToObjectWhenBackedEnumValueIsUnknownThenThePropertyIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "currency" of %s: No case matches "EUR"';
        $this->expectExceptionMessage(sprintf($template, Amount::class));

        /** @When an Amount is hydrated with an unknown currency */
        $mapper->toObject(type: Amount::class, source: ['amount' => 1, 'currency' => 'EUR']);
    }

    public function testToObjectWhenFactoryParameterIsInvalidThenTheParameterIsNamed(): void
    {
        /** @Given a mapper that builds LineItem through its factory */
        $mapper = Mapper::create()->withMapping(
            type: LineItem::class,
            mapping: FactoryMethod::using(method: 'of')
        );

        /** @Then an exception naming the parameter is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map factory parameter "amount": Cannot resolve %s from null.';
        $this->expectExceptionMessage(sprintf($template, Amount::class));

        /** @When a LineItem is hydrated with a null amount */
        $mapper->toObject(type: LineItem::class, source: ['amount' => null, 'reference' => 'r-1']);
    }

    public function testToObjectWhenFractionFeedsAnIntegerThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "count" of %s: Number 12.7 is not an integer.';
        $this->expectExceptionMessage(sprintf($template, Scalars::class));

        /** @When a Scalars is hydrated with a fraction for its integer */
        $mapper->toObject(
            type: Scalars::class,
            source: ['count' => 12.7, 'label' => 'x', 'ratio' => 1.5, 'active' => true]
        );
    }

    public function testToObjectWhenArrayFeedsAPureEnumThenUnmappableSourceNamesItsType(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing the received type is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('No case matches "array" on enum Test\\TinyBlocks\\Mapper\\Models\\Severity.');

        /** @When a Mood is hydrated with a list for its severity */
        $mapper->toObject(type: Mood::class, source: ['severity' => ['HIGH']]);
    }

    public function testToObjectWhenIntegerBackedEnumArrivesAsTextThenTheCaseIsResolved(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a Task is hydrated with a numeric text for its priority */
        $task = $mapper->toObject(type: Task::class, source: ['name' => 'ship', 'priority' => '2']);

        /** @Then the matching case is resolved */
        self::assertSame(Priority::HIGH, $task->priority);
    }

    public function testToObjectWhenCodecReceivesAnotherTypeThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with a Codec that decodes text */
        $mapper = Mapper::create()->withMapping(type: MemberId::class, mapping: Codec::from(
            decode: static fn(string $value): MemberId => new MemberId(value: $value),
            encode: static fn(MemberId $memberId): string => $memberId->value()
        ));

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "memberId" of %s: Cannot map the source to ';
        $this->expectExceptionMessage(sprintf($template, Owner::class));

        /** @When an Owner is hydrated with a list for its member id */
        $mapper->toObject(type: Owner::class, source: ['name' => 'Alice', 'memberId' => ['m-1']]);
    }

    public function testToObjectWhenTypeCannotBeInstantiatedThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the type is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot build an instance of Test\\TinyBlocks\\Mapper\\Models\\PaymentMethod: ');

        /** @When an abstract type without a mapping is requested */
        $mapper->toObject(type: PaymentMethod::class, source: ['payerId' => 'alice']);
    }

    public function testToObjectWhenUnknownTextFeedsABooleanThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "active" of %s: Text "maybe" is not a boolean.';
        $this->expectExceptionMessage(sprintf($template, Scalars::class));

        /** @When a Scalars is hydrated with text that is not a boolean */
        $mapper->toObject(
            type: Scalars::class,
            source: ['count' => 1, 'label' => 'x', 'ratio' => 1.5, 'active' => 'maybe']
        );
    }

    public function testToObjectWhenCodecReceivesAnIncompleteElementThenTheElementIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the element is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map element "0" of %s: Too few arguments to function';
        $this->expectExceptionMessage(sprintf($template, Tenders::class));

        /** @When a collection is hydrated with an element that has no currency */
        $mapper->toObject(type: Tenders::class, source: ['10']);
    }

    #[DataProvider('impossibleDatesDataProvider')]
    public function testToObjectWhenDateIsEmptyOrDoesNotExistThenUnmappableSourceIsRaised(
        string $text,
        string $message
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When a Moment is hydrated with the text */
        $mapper->toObject(type: Moment::class, source: ['at' => $text]);
    }

    public function testToObjectWhenRequiredFactoryParameterIsAbsentThenTheParameterIsNamed(): void
    {
        /** @Given a mapper with a factory on CalendarEvent */
        $mapper = Mapper::create()->withMapping(
            type: CalendarEvent::class,
            mapping: FactoryMethod::using(method: 'of')
        );

        /** @Then an exception naming the parameter is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Factory parameter "title" has no source key "title".');

        /** @When a CalendarEvent is hydrated without its title */
        $mapper->toObject(type: CalendarEvent::class, source: ['color' => 'red']);
    }

    public function testToObjectWhenJsonHasAnIntegerBeyondTheNativeRangeThenItsDigitsAreKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an Owner is hydrated from JSON with a large numeric id */
        $owner = $mapper->toObject(type: Owner::class, source: '{"name":"Alice","memberId":12345678901234567890}');

        /** @Then every digit of the id is kept */
        self::assertSame('12345678901234567890', $owner->memberId->value());
    }

    public function testToObjectWhenContextReadsAScalarAsAnObjectThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapping that hands a number to the context */
        $mapping = new class () implements Mapping {
            public function read(mixed $source, MappingContext $context): object
            {
                return $context->read(type: Amount::class, source: 7);
            }

            public function write(object $subject, MappingContext $context): mixed
            {
                return [];
            }
        };

        /** @And a mapper holding it */
        $mapper = Mapper::create()->withMapping(type: Order::class, mapping: $mapping);

        /** @Then an exception describing the source is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Source is neither a JSON string nor an iterable, got int.');

        /** @When an Order is hydrated */
        $mapper->toObject(type: Order::class, source: []);
    }

    public function testToObjectWhenFactoryWithManyParametersReceivesAScalarThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with a factory on CalendarEvent */
        $mapper = Mapper::create()->withMapping(
            type: CalendarEvent::class,
            mapping: FactoryMethod::using(method: 'of')
        );

        /** @Then an exception describing the source is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Factory with multiple parameters requires an array source, got string.');

        /** @When a CalendarEvent is hydrated from text */
        $mapper->toObject(type: CalendarEvent::class, source: 'launch');
    }

    public static function booleanTextsDataProvider(): array
    {
        return [
            'One'        => ['text' => '1', 'expected' => true],
            'Zero'       => ['text' => '0', 'expected' => false],
            'True'       => ['text' => 'true', 'expected' => true],
            'False'      => ['text' => 'false', 'expected' => false],
            'Empty text' => ['text' => '', 'expected' => false]
        ];
    }

    public static function impossibleDatesDataProvider(): array
    {
        return [
            'Zero date'        => [
                'text'    => '0000-00-00 00:00:00',
                'message' => 'from "0000-00-00 00:00:00": the date does not exist.'
            ],
            'Empty text'       => ['text' => '', 'message' => 'property "at" of'],
            'Blank text'       => ['text' => "\0", 'message' => 'from an empty string.'],
            'Day out of range' => ['text' => '2024-02-31', 'message' => 'the date does not exist.']
        ];
    }

    public static function integralNumbersDataProvider(): array
    {
        return [
            'Float'         => ['number' => 12.0],
            'Integer text'  => ['number' => '12'],
            'Float text'    => ['number' => '12.0'],
            'Exponent text' => ['number' => '1.2e1']
        ];
    }
}
