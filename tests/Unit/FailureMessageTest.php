<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Charge;
use Test\TinyBlocks\Mapper\Models\Choices;
use Test\TinyBlocks\Mapper\Models\Claim;
use Test\TinyBlocks\Mapper\Models\Currencies;
use Test\TinyBlocks\Mapper\Models\Donation;
use Test\TinyBlocks\Mapper\Models\Employee;
use Test\TinyBlocks\Mapper\Models\Floor;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\Moment;
use Test\TinyBlocks\Mapper\Models\Order;
use Test\TinyBlocks\Mapper\Models\Owner;
use Test\TinyBlocks\Mapper\Models\PaymentMethod;
use Test\TinyBlocks\Mapper\Models\PaymentMethods;
use Test\TinyBlocks\Mapper\Models\Pix;
use Test\TinyBlocks\Mapper\Models\Refunds;
use Test\TinyBlocks\Mapper\Models\Scalars;
use Test\TinyBlocks\Mapper\Models\Tender;
use Test\TinyBlocks\Mapper\Models\Till;
use TinyBlocks\Mapper\Exceptions\MappingFailure;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Subtype;

final class FailureMessageTest extends TestCase
{
    public function testToObjectWhenNestedKeyIsUnknownThenTheCauseIsKept(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @When a basket is hydrated with an unknown key in its line */
        try {
            $mapper->toObject(type: Order::class, source: ['amount' => ['admin' => true]]);
            self::fail('UnexpectedKey was expected.');
        } catch (UnexpectedKey $failure) {
            /** @Then the refusal of the key is the previous exception */
            self::assertInstanceOf(UnexpectedKey::class, $failure->getPrevious());
        }
    }

    public function testToObjectWhenPlaceIsDeepThenItsReasonIsStillWhole(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an employee without a valid name, below ten managers */
        $employee = array_reduce(
            range(1, 10),
            static fn(array $report): array => ['name' => 'Alice', 'manager' => $report],
            ['name' => []]
        );

        /** @Then an exception whose long place still ends in the innermost one is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "manager" of %s: Cannot map property "name" of %s: ';
        $this->expectExceptionMessage(sprintf($template, Employee::class, Employee::class));

        /** @When the employee is hydrated */
        $mapper->toObject(type: Employee::class, source: $employee);
    }

    public function testToObjectWhenNestedKeyIsUnknownThenItsPlaceIsNamed(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @Then an exception naming the property and the element is raised */
        $this->expectException(UnexpectedKey::class);
        $template = 'Cannot map property "refunds" of %s: Cannot map element "1" of %s: Unknown source key "admin"';
        $this->expectExceptionMessage(sprintf($template, Claim::class, Refunds::class));

        /** @When a claim is hydrated with an unknown key in its second refund */
        $mapper->toObject(type: Claim::class, source: ['code' => 'c-1', 'refunds' => [
            ['amount' => ['amount' => 1, 'currency' => 'BRL'], 'reference' => 'r-1'],
            ['amount' => ['amount' => 2, 'currency' => 'BRL'], 'reference' => 'r-2', 'admin' => true]
        ]]);
    }

    public function testToObjectWhenNativeFailureIsLongThenItsMessageIsCut(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then a message with the start of the native one is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessageMatches('/: "a{499}\.\.\. \(\d+ bytes\)$/');

        /** @When a codec raises a native error with the whole text */
        $mapper->toObject(type: Tender::class, source: sprintf('10 %s', str_repeat('a', 1000)));
    }

    public function testToObjectWhenNestedSubtypeIsUnknownThenItsPlaceIsNamed(): void
    {
        /** @Given a mapper with the subtypes of a payment method */
        $mapper = Mapper::create()->withMapping(
            type: PaymentMethod::class,
            mapping: Subtype::by(field: 'type', types: [Pix::class])
        );

        /** @Then an exception naming the property is raised */
        $this->expectException(UnknownSubtype::class);
        $template = 'Cannot map property "paymentMethod" of %s: No subtype case matches value "cash\n"';
        $this->expectExceptionMessage(sprintf($template, Charge::class));

        /** @When a charge is hydrated with an unknown payment method */
        $mapper->toObject(type: Charge::class, source: ['paymentMethod' => ['type' => "cash\n"]]);
    }

    public function testToPropertiesWhenNestedKeyIsUnknownThenItsPlaceIsNamed(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @Then an exception naming the property and the element is raised */
        $this->expectException(UnexpectedKey::class);
        $template = 'Cannot map property "refunds" of %s: Cannot map element "1" of %s: Unknown source key "admin"';
        $this->expectExceptionMessage(sprintf($template, Claim::class, Refunds::class));

        /** @When the row of a claim has an unknown key in its second refund */
        $mapper->toProperties(type: Claim::class, paths: [], source: ['code' => 'c-1', 'refunds' => [
            ['amount' => ['amount' => 1, 'currency' => 'BRL'], 'reference' => 'r-1'],
            ['amount' => ['amount' => 2, 'currency' => 'BRL'], 'reference' => 'r-2', 'admin' => true]
        ]]);
    }

    public function testToObjectWhenClassHasNoNameThenItsFileIsNotInTheMessage(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @And a class without a name */
        $anonymous = new class {
            public ?int $count = null;

            public ?int $total = null;
        };

        /** @Then a message without the path of the file is raised */
        $this->expectException(UnexpectedKey::class);
        $this->expectExceptionMessage('Unknown source key "sum" while mapping class@anonymous.');

        /** @When the class is hydrated with an unknown key */
        $mapper->toObject(type: $anonymous::class, source: ['sum' => 1]);
    }

    public function testToObjectWhenFactoryReturnsNoObjectThenTheFactoryIsNamed(): void
    {
        /** @Given a mapper with a factory that returns nothing */
        $mapper = Mapper::create()->withMapping(
            type: Claim::class,
            mapping: FactoryMethod::using(method: 'none')
        );

        /** @Then an exception naming the factory is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Factory %s::none returned null, and not an object.';
        $this->expectExceptionMessage(sprintf($template, Claim::class));

        /** @When a claim is hydrated */
        $mapper->toObject(type: Claim::class, source: 'c-1');
    }

    public function testToPropertiesWhenNestedSubtypeIsUnknownThenItsPlaceIsNamed(): void
    {
        /** @Given a mapper with the subtypes of a payment method */
        $mapper = Mapper::create()->withMapping(
            type: PaymentMethod::class,
            mapping: Subtype::by(field: 'type', types: [Pix::class])
        );

        /** @Then an exception naming the property is raised */
        $this->expectException(UnknownSubtype::class);
        $template = 'Cannot map property "paymentMethod" of %s: No subtype case matches value "cash"';
        $this->expectExceptionMessage(sprintf($template, Charge::class));

        /** @When the row of a charge has an unknown payment method */
        $mapper->toProperties(type: Charge::class, paths: [], source: ['paymentMethod' => ['type' => 'cash']]);
    }

    #[DataProvider('unsafeValuesDataProvider')]
    public function testToObjectWhenReceivedValueIsUnsafeThenTheMessageIsPrintable(
        string $type,
        array $source,
        string $message
    ): void {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @Then a message with an escaped and short value is raised */
        $this->expectException(MappingFailure::class);
        $this->expectExceptionMessage($message);

        /** @When the type is hydrated with the value */
        $mapper->toObject(type: $type, source: $source);
    }

    public function testToObjectWhenSubtypeOfAnElementIsUnknownThenItsPlaceIsNamed(): void
    {
        /** @Given a mapper with the subtypes of a payment method */
        $mapper = Mapper::create()->withMapping(
            type: PaymentMethod::class,
            mapping: Subtype::by(field: 'type', types: [Pix::class])
        );

        /** @Then an exception naming the element is raised */
        $this->expectException(UnknownSubtype::class);
        $template = 'Cannot map element "0" of %s: No subtype case matches value "cash"';
        $this->expectExceptionMessage(sprintf($template, PaymentMethods::class));

        /** @When a collection is hydrated with an unknown payment method */
        $mapper->toObject(type: PaymentMethods::class, source: [['type' => 'cash']]);
    }

    public function testToObjectWhenDateIsMalformedThenItsTextIsInNoPreviousException(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a moment is hydrated with a malformed date */
        try {
            $mapper->toObject(type: Moment::class, source: ['at' => '2024-01-01 ?']);
            self::fail('UnmappableSource was expected.');
        } catch (UnmappableSource $failure) {
            /** @Then the refusal of the date is the first cause */
            self::assertNull($failure->getPrevious()?->getPrevious());
        }
    }

    public function testToObjectWhenFactoryParameterHasAnUnknownKeyThenItsPlaceIsNamed(): void
    {
        /** @Given a mapper that builds a claim through its factory */
        $mapper = Mapper::create()
            ->rejectingUnknownKeys()
            ->withMapping(type: Claim::class, mapping: FactoryMethod::using(method: 'of'));

        /** @Then an exception naming the parameter and the element is raised */
        $this->expectException(UnexpectedKey::class);
        $template = 'Cannot map factory parameter "refunds": Cannot map element "1" of %s: Unknown source key "admin"';
        $this->expectExceptionMessage(sprintf($template, Refunds::class));

        /** @When a claim is hydrated with an unknown key in its second refund */
        $mapper->toObject(type: Claim::class, source: ['code' => 'c-1', 'refunds' => [
            ['amount' => ['amount' => 1, 'currency' => 'BRL'], 'reference' => 'r-1'],
            ['amount' => ['amount' => 2, 'currency' => 'BRL'], 'reference' => 'r-2', 'admin' => true]
        ]]);
    }

    public function testToObjectWhenDeclaredFactoryReturnsNoObjectThenTheFactoryIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the factory is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Factory %s::of returned string, and not an object.';
        $this->expectExceptionMessage(sprintf($template, Donation::class));

        /** @When a donation is hydrated */
        $mapper->toObject(type: Donation::class, source: ['cents' => 5, 'donor' => 'ada']);
    }

    public function testToObjectWhenAnotherObjectFeedsAWrapperThenTheReceivedTypeIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the wanted type and the received one is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot resolve %s from value of type %s.';
        $this->expectExceptionMessage(sprintf($template, MemberId::class, Floor::class));

        /** @When an owner is hydrated with an object of another class */
        $mapper->toObject(type: Owner::class, source: ['name' => 'ada', 'memberId' => new Floor(number: 1)]);
    }

    public function testToObjectWhenSubtypeOfAFactoryParameterIsUnknownThenItsPlaceIsNamed(): void
    {
        /** @Given a mapper that builds a till through its factory */
        $mapper = Mapper::create()
            ->withMapping(type: Till::class, mapping: FactoryMethod::using(method: 'of'))
            ->withMapping(type: PaymentMethod::class, mapping: Subtype::by(field: 'type', types: [Pix::class]));

        /** @Then an exception naming the parameter is raised */
        $this->expectException(UnknownSubtype::class);
        $this->expectExceptionMessage(
            'Cannot map factory parameter "accepted": No subtype case matches value "cash"'
        );

        /** @When a till is hydrated with an unknown payment method */
        $mapper->toObject(type: Till::class, source: ['name' => 't-1', 'accepted' => ['type' => 'cash']]);
    }

    public static function unsafeValuesDataProvider(): array
    {
        return [
            'Boolean'                 => [
                'type'    => Scalars::class,
                'source'  => ['active' => "no\n\e[31m/é"],
                'message' => 'Text "no\n\u001b[31m/\u00e9" is not a boolean.'
            ],
            'Integer'                 => [
                'type'    => Scalars::class,
                'source'  => ['count' => "1.5\n"],
                'message' => 'Number 1.5\n is not an integer.'
            ],
            'Enum'                    => [
                'type'    => Amount::class,
                'source'  => ['currency' => "E\x7FR"],
                'message' => 'No case matches "E\u007fR" on enum'
            ],
            'Invalid UTF-8'           => [
                'type'    => Amount::class,
                'source'  => ['currency' => "\xFF"],
                'message' => 'No case matches "\ufffd" on enum'
            ],
            'Unknown key'             => [
                'type'    => Amount::class,
                'source'  => ["a\nb" => 1],
                'message' => 'Unknown source key "a\nb" while mapping'
            ],
            'Element key'             => [
                'type'    => Currencies::class,
                'source'  => ["a\nb" => 'EUR'],
                'message' => 'Cannot map element "a\nb" of'
            ],
            'Union'                   => [
                'type'    => Choices::class,
                'source'  => ['sizes' => "a\nb"],
                'message' => 'Value "a\nb" fits no type of array|int.'
            ],
            'Text at the limit'       => [
                'type'    => Amount::class,
                'source'  => ['currency' => str_repeat('a', 100)],
                'message' => sprintf('No case matches "%s" on', str_repeat('a', 100))
            ],
            'Long text'               => [
                'type'    => Amount::class,
                'source'  => ['currency' => str_repeat('a', 101)],
                'message' => sprintf('No case matches "%s... (101 bytes)" on', str_repeat('a', 100))
            ],
            'Text cut in a character' => [
                'type'    => Amount::class,
                'source'  => ['currency' => sprintf('a%s', str_repeat('é', 60))],
                'message' => sprintf('No case matches "a%s... (121 bytes)" on', str_repeat('é', 49))
            ]
        ];
    }
}
