<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Alias;
use Test\TinyBlocks\Mapper\Models\Button;
use Test\TinyBlocks\Mapper\Models\Card;
use Test\TinyBlocks\Mapper\Models\Follower;
use Test\TinyBlocks\Mapper\Models\Gauge;
use Test\TinyBlocks\Mapper\Models\Handle;
use Test\TinyBlocks\Mapper\Models\Holder;
use Test\TinyBlocks\Mapper\Models\Hook;
use Test\TinyBlocks\Mapper\Models\Landmark;
use Test\TinyBlocks\Mapper\Models\Member;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\Nickname;
use Test\TinyBlocks\Mapper\Models\Point;
use Test\TinyBlocks\Mapper\Models\Profession;
use Test\TinyBlocks\Mapper\Models\Reading;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Structured;

final class NullValueTest extends TestCase
{
    public function testToObjectWhenNullIsNestedThenTheDeclaredFactoryRuns(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a card is read with null for its greeting and for its alias */
        $card = $mapper->toObject(type: Card::class, source: ['id' => 1, 'alias' => null, 'greeting' => null]);

        /** @Then the greeting is the one that its factory gives for null */
        self::assertSame('hello', $card->greeting->text);

        /** @And the property that allows null holds it */
        self::assertNull($card->alias);
    }

    #[DataProvider('refusalsDataProvider')]
    public function testToObjectWhenNestedNullIsNotAcceptedThenUnmappableSourceIsRaised(
        string $type,
        Mapper $mapper,
        string $message
    ): void {
        /** @Given a mapper and a type that holds an object which takes no null */
        /** @Then an exception naming the refused object is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When null is read for that object */
        $mapper->toObject(type: $type, source: ['id' => 1, 'held' => null]);
    }

    #[DataProvider('holdersDataProvider')]
    public function testToObjectAndToArrayWhenNestedObjectHoldsNullThenRoundTripIsLossless(object $original): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And the array it writes for an object that ends in null */
        $written = $mapper->toArray(source: $original);

        /** @When the array is read back */
        $rebuilt = $mapper->toObject(type: $original::class, source: $written);

        /** @Then the rebuilt object equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectWhenAListHoldsNullAndTheHeldTypeHasARuleThenThePropertyIsNull(): void
    {
        /** @Given a mapper with a rule on the type that Holder holds */
        $mapper = Mapper::create()->withMapping(type: MemberId::class, mapping: Structured::create());

        /** @When a holder is read from the list that toArray writes for null */
        $holder = $mapper->toObject(type: Holder::class, source: [null]);

        /** @Then the property is null */
        self::assertNull($holder->memberId);
    }

    public static function holdersDataProvider(): array
    {
        return [
            'one level'               => [new Member(id: 1, held: new Nickname(value: null))],
            'two levels'              => [new Profession(id: 1, held: new Alias(nickname: new Nickname(value: null)))],
            'property without a type' => [new Button(id: 1, held: new Hook(action: null))]
        ];
    }

    public static function refusalsDataProvider(): array
    {
        $template = 'Cannot resolve %s from null.';

        return [
            'text that is not nullable'       => [
                Follower::class,
                Mapper::create(),
                sprintf($template, Handle::class)
            ],
            'object with many properties'     => [
                Landmark::class,
                Mapper::create(),
                sprintf($template, Point::class)
            ],
            'type with a registered rule'     => [
                Member::class,
                Mapper::create()->withMapping(type: Nickname::class, mapping: FactoryMethod::using(method: 'of')),
                sprintf($template, Nickname::class)
            ],
            'inner type with a rule'          => [
                Profession::class,
                Mapper::create()->withMapping(type: Nickname::class, mapping: FactoryMethod::using(method: 'of')),
                sprintf($template, Alias::class)
            ],
            'property computed by a get hook' => [
                Gauge::class,
                Mapper::create(),
                sprintf($template, Reading::class)
            ]
        ];
    }
}
