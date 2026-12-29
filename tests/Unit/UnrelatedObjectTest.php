<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Counterfeit;
use Test\TinyBlocks\Mapper\Models\DebitCard;
use Test\TinyBlocks\Mapper\Models\Mirage;
use Test\TinyBlocks\Mapper\Models\Order;
use Test\TinyBlocks\Mapper\Models\PaymentMethod;
use Test\TinyBlocks\Mapper\Models\Pix;
use Test\TinyBlocks\Mapper\Models\Refund;
use Test\TinyBlocks\Mapper\Models\Refunds;
use Test\TinyBlocks\Mapper\Models\Title;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Subtype;

final class UnrelatedObjectTest extends TestCase
{
    public function testToObjectWhenASubclassIsGivenThenItIsReturned(): void
    {
        /** @Given a mapper whose codec gives an implementation of the abstract type */
        $mapper = Mapper::create()->withMapping(type: PaymentMethod::class, mapping: Codec::from(
            decode: static fn(string $token): PaymentMethod => new DebitCard(cardNumber: $token),
            encode: static fn(PaymentMethod $method): string => $method::class
        ));

        /** @When the source is mapped to the abstract type */
        $method = $mapper->toObject(type: PaymentMethod::class, source: ['tok-1']);

        /** @Then the implementation is returned */
        self::assertInstanceOf(DebitCard::class, $method);
    }

    #[DataProvider('unrelatedObjectsDataProvider')]
    public function testToObjectWhenAnotherClassIsGivenThenUnmappableSourceIsRaised(
        string $type,
        string $given,
        Mapper $mapper,
        array $source
    ): void {
        /** @Given a mapper whose rule for the type gives an object of another class */
        $template = 'Cannot map the source to %s: it gave %s, which is not of that type.';

        /** @Then an exception naming both classes is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage(sprintf($template, $type, $given));

        /** @When the source is mapped to the type */
        $mapper->toObject(type: $type, source: $source);
    }

    public function testBuildFromWhenTheFactoryGivesAnotherClassThenUnmappableSourceIsRaised(): void
    {
        /** @Given a class whose declared factory gives an object of another class */
        $template = 'Cannot map the source to %s: it gave %s, which is not of that type.';

        /** @Then an exception naming both classes is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage(sprintf($template, Counterfeit::class, Title::class));

        /** @When the class builds itself from a source */
        Counterfeit::buildFrom(source: ['serial' => 's-1']);
    }

    public function testToObjectWhenAnElementIsOfAnotherClassThenUnmappableSourceNamesItsPlace(): void
    {
        /** @Given a mapper whose codec for the elements gives an object of another class */
        $mapper = Mapper::create()->withMapping(type: Refund::class, mapping: Codec::from(
            decode: static fn(int $number): object => new Title(title: (string) $number),
            encode: static fn(Refund $refund): string => $refund->reference
        ));

        /** @And the message that names the element and both classes */
        $template = 'Cannot map element "0" of %s: Cannot map the source to %s: it gave %s, which is not of that type.';

        /** @Then an exception naming the place of the element is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage(sprintf($template, Refunds::class, Refund::class, Title::class));

        /** @When a collection of that type is mapped */
        $mapper->toObject(type: Refunds::class, source: [7]);
    }

    public function testToPropertiesWhenAPropertyIsOfAnotherClassThenUnmappableSourceNamesIt(): void
    {
        /** @Given a mapper whose codec for the type of a property gives an object of another class */
        $mapper = Mapper::create()->withMapping(type: Amount::class, mapping: Codec::from(
            decode: static fn(string $text): object => new Title(title: $text),
            encode: static fn(Amount $amount): string => $amount->currency->value
        ));

        /** @And the message that names the property and both classes */
        $template = 'Cannot map property "amount" of %s: Cannot map the source to %s: it gave %s, which is not of that '
            . 'type.';

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage(sprintf($template, Order::class, Amount::class, Title::class));

        /** @When the properties are resolved without building the owner */
        $mapper->toProperties(type: Order::class, paths: [], source: ['amount' => 'BRL']);
    }

    public static function unrelatedObjectsDataProvider(): array
    {
        $codec = Codec::from(
            decode: static fn(string $text): object => new Title(title: $text),
            encode: static fn(Amount $amount): string => $amount->currency->value
        );
        $subtype = Subtype::by(field: 'type', types: [Pix::class, DebitCard::class]);
        $defaulted = Subtype::by(
            field: 'type',
            types: [Pix::class],
            default: static fn(): Title => new Title(title: 'none')
        );

        return [
            'Codec'                  => [
                'type'   => Amount::class,
                'given'  => Title::class,
                'mapper' => Mapper::create()->withMapping(type: Amount::class, mapping: $codec),
                'source' => ['BRL']
            ],
            'Scalar codec'           => [
                'type'   => Mirage::class,
                'given'  => Title::class,
                'mapper' => Mapper::create(),
                'source' => ['lake']
            ],
            'Default of a subtype'   => [
                'type'   => PaymentMethod::class,
                'given'  => Title::class,
                'mapper' => Mapper::create()->withMapping(type: PaymentMethod::class, mapping: $defaulted),
                'source' => ['type' => 'cash']
            ],
            'Declared factory'       => [
                'type'   => Counterfeit::class,
                'given'  => Title::class,
                'mapper' => Mapper::create(),
                'source' => ['serial' => 's-1']
            ],
            'Registered factory'     => [
                'type'   => Counterfeit::class,
                'given'  => Title::class,
                'mapper' => Mapper::create()->withMapping(
                    type: Counterfeit::class,
                    mapping: FactoryMethod::using(method: 'of')
                ),
                'source' => ['serial' => 's-1']
            ],
            'Sibling case of a type' => [
                'type'   => Pix::class,
                'given'  => DebitCard::class,
                'mapper' => Mapper::create()->withMapping(type: PaymentMethod::class, mapping: $subtype),
                'source' => ['type' => 'debit_card', 'cardNumber' => 'tok-1']
            ]
        ];
    }
}
