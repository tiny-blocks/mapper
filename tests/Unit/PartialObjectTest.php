<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use ArrayObject;
use Error;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Beacon;
use Test\TinyBlocks\Mapper\Models\Dial;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Transient;

final class PartialObjectTest extends TestCase
{
    public function testToArrayWhenAHookFailsThenItIsNotReadAgain(): void
    {
        /** @Given a beacon that counts the attempts to read its light */
        $beacon = new Beacon();

        /** @And no attempt so far */
        Beacon::$attempts = 0;

        /** @Then the error of the first attempt is raised */
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Attempt 1 gave no light.');

        /** @When the beacon is written */
        Mapper::create()->toArray(source: $beacon);
    }

    public function testToArrayWhenAPropertyWasNeverSetThenItIsLeftOut(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an amount read without its currency */
        $amount = $mapper->toObject(type: Amount::class, source: ['amount' => 50]);

        /** @When the amount is written */
        $array = $mapper->toArray(source: $amount);

        /** @Then only the property that has a value is written */
        self::assertSame(['amount' => 50], $array);
    }

    public function testToArrayWhenAHookFailsThenItsErrorReachesTheCaller(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an object whose get hook raises an error */
        $meter = new class {
            public int $reading = 7;

            public int $broken {
                get => throw new Error('The meter is broken.');
            }
        };

        /** @Then the error of the hook is raised */
        $this->expectException(Error::class);
        $this->expectExceptionMessage('The meter is broken.');

        /** @When the object is written */
        $mapper->toArray(source: $meter);
    }

    #[DataProvider('unsetObjectsDataProvider')]
    public function testToArrayWhenTheOnlyPropertyWasNeverSetThenNothingIsWritten(object $source, array $expected): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the object is written */
        $array = $mapper->toArray(source: $source);

        /** @Then the written form is the one of an object without properties */
        self::assertSame($expected, $array);
    }

    public function testToArrayWhenALayoutPropertyWasNeverSetThenItsHookDoesNotRun(): void
    {
        /** @Given a mapper that writes the position of a dial in a column */
        $mapper = Mapper::create()->withMapping(
            type: Dial::class,
            mapping: Layout::from(paths: ['position' => 'dial_position'])
        );

        /** @And no turn so far */
        Dial::$turns = 0;

        /** @When a dial without a position is written */
        $mapper->toArray(source: new Dial());

        /** @Then it was not turned */
        self::assertSame(0, Dial::$turns);
    }

    public function testToArrayWhenTheHookOfTheOnlyPropertyFailsThenItsErrorReachesTheCaller(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an object whose only property raises an error */
        $meter = new class {
            public int $broken {
                get => throw new Error('The meter is broken.');
            }
        };

        /** @Then the error of the hook is raised */
        $this->expectException(Error::class);
        $this->expectExceptionMessage('The meter is broken.');

        /** @When the object is written */
        $mapper->toArray(source: $meter);
    }

    public static function unsetObjectsDataProvider(): array
    {
        $ticket = new class {
            public string $code;
        };

        return [
            'no property'            => ['source' => new stdClass(), 'expected' => []],
            'one property'           => ['source' => $ticket, 'expected' => []],
            'beside a transient one' => [
                'source'   => new class {
                    public string $code;

                    #[Transient]
                    public int $visits = 0;
                },
                'expected' => []
            ],
            'held by an object'      => [
                'source'   => (object) ['seat' => 7, 'ticket' => $ticket],
                'expected' => ['seat' => 7, 'ticket' => []]
            ],
            'held by a collection'   => ['source' => new ArrayObject([$ticket]), 'expected' => [[]]]
        ];
    }
}
