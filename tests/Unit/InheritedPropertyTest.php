<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Block;
use Test\TinyBlocks\Mapper\Models\Contract;
use Test\TinyBlocks\Mapper\Models\CountedKiosk;
use Test\TinyBlocks\Mapper\Models\Fork;
use Test\TinyBlocks\Mapper\Models\PublicSession;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;

final class InheritedPropertyTest extends TestCase
{
    public function testToObjectWhenTraitDeclaresAPropertyOfItsOwnTypeThenItIsBuilt(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a class that takes a self property from a trait is hydrated */
        $block = $mapper->toObject(type: Block::class, source: ['hash' => 'b', 'previous' => ['hash' => 'a']]);

        /** @Then the property holds the class that uses the trait */
        self::assertSame('a', $block->previous?->hash);
    }

    public function testToObjectWhenParentRestrictsTheWriteOfADefaultThenItIsApplied(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a child of a class with private(set) properties is hydrated without one of them */
        $contract = $mapper->toObject(type: Contract::class, source: ['number' => 'c-1']);

        /** @Then the default of the inherited property is applied */
        self::assertSame(1, $contract->pages);
    }

    public function testToObjectWhenTraitDeclaresAFactoryWithItsOwnTypeThenItIsCalled(): void
    {
        /** @Given a mapper that builds a block through a factory of its trait */
        $mapper = Mapper::create()->withMapping(
            type: Block::class,
            mapping: FactoryMethod::using(method: 'following')
        );

        /** @When a block with a previous one is hydrated */
        $block = $mapper->toObject(
            type: Block::class,
            source: ['hash' => 'b', 'previous' => ['hash' => 'a', 'previous' => null]]
        );

        /** @Then the factory received the previous block */
        self::assertSame('A', $block->previous?->hash);
    }

    public function testToObjectWhenTraitDeclaresAPropertyOfTheParentTypeThenItIsBuilt(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a class that takes a parent property from a trait is hydrated */
        $fork = $mapper->toObject(type: Fork::class, source: ['hash' => 'b', 'origin' => ['hash' => 'a']]);

        /** @Then the property holds the parent of the class that uses the trait */
        self::assertSame(Block::class, get_debug_type($fork->origin));
    }

    public function testToObjectWhenParentRestrictsTheWriteOfAPropertyThenTheChildIsBuilt(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a child of a class with private(set) properties is hydrated */
        $contract = $mapper->toObject(type: Contract::class, source: ['number' => 'c-1', 'pages' => 3]);

        /** @Then every inherited property has its value */
        self::assertEquals(new Contract(number: 'c-1', pages: 3), $contract);
    }

    public function testToArrayWhenChildMarksAnInheritedPropertyAsTransientThenItIsLeftOut(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an object whose class redeclares a property as transient is written */
        $array = $mapper->toArray(source: new PublicSession());

        /** @Then the declaration of the child wins */
        self::assertSame(['user' => '', 'device' => ''], $array);
    }

    public function testToObjectWhenChildMarksAnInheritedPropertyAsTransientThenItIsNotRead(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the source has the property that the child marks as transient */
        $session = $mapper->toObject(type: PublicSession::class, source: ['user' => 'ada', 'secret' => 'forged']);

        /** @Then the property keeps its own value */
        self::assertSame('kept', $session->secret);
    }

    public function testToObjectWhenChildDeclaresAStaticPropertyThenThePrivateOneOfTheParentIsRead(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the source has the private property of the parent */
        $kiosk = $mapper->toObject(type: CountedKiosk::class, source: ['city' => 'Rome', 'visits' => 4]);

        /** @Then the static property of the same name does not hide it */
        self::assertSame(4, $kiosk->visits());
    }
}
