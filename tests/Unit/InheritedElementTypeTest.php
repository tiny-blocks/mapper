<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Chargebacks;
use Test\TinyBlocks\Mapper\Models\Currency;
use Test\TinyBlocks\Mapper\Models\DisputedChargebacks;
use Test\TinyBlocks\Mapper\Models\PartialRefunds;
use Test\TinyBlocks\Mapper\Models\Refund;
use TinyBlocks\Mapper\Mapper;

final class InheritedElementTypeTest extends TestCase
{
    public function testToObjectWhenOnlyTheParentDeclaresTheElementTypeThenElementsAreBuilt(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a collection that takes the element type of its parent is mapped */
        $refunds = $mapper->toObject(
            type: PartialRefunds::class,
            source: [['amount' => ['amount' => 100, 'currency' => 'BRL'], 'reference' => 'r-1']]
        );

        /** @Then it holds the elements of the type that the parent declares */
        self::assertEquals(PartialRefunds::createFrom(elements: [
            new Refund(amount: new Amount(amount: 100, currency: Currency::BRL), reference: 'r-1')
        ]), $refunds);
    }

    public function testToObjectWhenTheClassDeclaresItsOwnElementTypeThenItWinsOverTheParent(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a collection with an element type of its own is mapped */
        $chargebacks = $mapper->toObject(
            type: Chargebacks::class,
            source: [['amount' => 100, 'currency' => 'BRL']]
        );

        /** @Then it holds the elements of the type that it declares */
        self::assertEquals(
            Chargebacks::createFrom(elements: [new Amount(amount: 100, currency: Currency::BRL)]),
            $chargebacks
        );
    }

    public function testToObjectWhenTwoAncestorsDeclareAnElementTypeThenTheNearestOneIsBuilt(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a collection with two ancestors that declare an element type is mapped */
        $chargebacks = $mapper->toObject(
            type: DisputedChargebacks::class,
            source: [['amount' => 100, 'currency' => 'BRL']]
        );

        /** @Then it holds the elements of the type that the nearest ancestor declares */
        self::assertEquals(
            DisputedChargebacks::createFrom(elements: [new Amount(amount: 100, currency: Currency::BRL)]),
            $chargebacks
        );
    }
}
