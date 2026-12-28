<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Batch;
use Test\TinyBlocks\Mapper\Models\Dose;
use Test\TinyBlocks\Mapper\Models\Payload;
use Test\TinyBlocks\Mapper\Models\Raw;
use Test\TinyBlocks\Mapper\Models\Remark;
use Test\TinyBlocks\Mapper\Models\Serial;
use Test\TinyBlocks\Mapper\Models\Weight;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;

final class CodecParameterTest extends TestCase
{
    public function testToObjectWhenDecodeMethodTakesNoParameterThenItIsNamed(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the method is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Method %s::from takes no parameter, so it cannot decode a value.';
        $this->expectExceptionMessage(sprintf($template, Raw::class));

        /** @When the type is hydrated */
        $mapper->toObject(type: Raw::class, source: ['x']);
    }

    #[DataProvider('acceptedValuesDataProvider')]
    public function testToObjectWhenDecodeParameterAcceptsTheValueThenItIsBuilt(
        string $type,
        mixed $value,
        mixed $expected
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the type is hydrated with the value */
        $instance = $mapper->toObject(type: $type, source: [$value]);

        /** @Then the decode method received the value */
        self::assertSame([$expected], $mapper->toArray(source: $instance));
    }

    public function testToObjectWhenOneDecodeParameterHasTheTypeOfTheValueThenItWins(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a weight that reads kilos and grams is hydrated with an integer */
        $weight = $mapper->toObject(type: Weight::class, source: [5]);

        /** @Then the method that takes an integer received it */
        self::assertSame(5, $weight->grams());
    }

    public function testToObjectWhenDecodeParameterIsAUnionWithAnArrayThenTheListIsReceived(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the type is hydrated with a list */
        $batch = $mapper->toObject(type: Batch::class, source: [1, 2]);

        /** @Then the decode method received the list */
        self::assertSame([1, 2], $batch->value());
    }

    #[DataProvider('refusedValuesDataProvider')]
    public function testToObjectWhenDecodeParameterRefusesTheValueThenUnmappableSourceIsRaised(
        string $type,
        mixed $value,
        string $received
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the received type is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot build %s from value of type %s.';
        $this->expectExceptionMessage(sprintf($template, $type, $received));

        /** @When the type is hydrated with the value */
        $mapper->toObject(type: $type, source: [$value]);
    }

    public static function refusedValuesDataProvider(): array
    {
        return [
            'Text as decimal'               => ['type' => Dose::class, 'value' => '5.5', 'received' => 'string'],
            'Decimal of a union'            => ['type' => Serial::class, 'value' => 5.5, 'received' => 'float'],
            'Integer that a decimal rounds' => [
                'type'     => Dose::class,
                'value'    => 9007199254740993,
                'received' => 'int'
            ],
            'Integer as nullable text'      => ['type' => Remark::class, 'value' => 7, 'received' => 'int']
        ];
    }

    public static function acceptedValuesDataProvider(): array
    {
        return [
            'Decimal'               => ['type' => Dose::class, 'value' => 5.5, 'expected' => 5.5],
            'Integer as decimal'    => ['type' => Dose::class, 'value' => 5, 'expected' => 5.0],
            'Largest exact integer' => [
                'type'     => Dose::class,
                'value'    => 9007199254740992,
                'expected' => 9007199254740992.0
            ],
            'Text of a union'       => ['type' => Serial::class, 'value' => 'a-1', 'expected' => 'a-1'],
            'Integer of a union'    => ['type' => Serial::class, 'value' => 7, 'expected' => 7],
            'Nullable text'         => ['type' => Remark::class, 'value' => 'late', 'expected' => 'late'],
            'Any value'             => ['type' => Payload::class, 'value' => true, 'expected' => true]
        ];
    }
}
