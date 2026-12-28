<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Choices;
use Test\TinyBlocks\Mapper\Models\Odometer;
use Test\TinyBlocks\Mapper\Models\Rental;
use Test\TinyBlocks\Mapper\Models\Scalars;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;

final class LosslessConversionTest extends TestCase
{
    public function testToObjectWhenUnionHasNoScalarThenPhpDecides(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "period" of %s: Cannot assign string to property';
        $this->expectExceptionMessage(sprintf($template, Rental::class));

        /** @When a rental is hydrated with a text for a date or a list */
        $mapper->toObject(type: Rental::class, source: ['period' => '2024-01-01']);
    }

    #[DataProvider('numbersAsTextDataProvider')]
    public function testToObjectWhenNumberFeedsATextThenNoDigitIsLost(float $number, string $expected): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a text property is hydrated with the number */
        $scalars = $mapper->toObject(type: Scalars::class, source: ['label' => $number]);

        /** @Then the text holds the same number */
        self::assertSame($expected, $scalars->label);
    }

    public function testToPropertiesWhenUnionTakesTheValueThenItKeepsItsType(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a row with a numeric text for an integer or boolean property is resolved */
        $properties = $mapper->toProperties(type: Choices::class, paths: [], source: ['level' => '5']);

        /** @Then the text is not converted */
        self::assertSame(['level' => '5'], $properties);
    }

    #[DataProvider('unfitUnionValuesDataProvider')]
    public function testToObjectWhenNoTypeOfTheUnionFitsThenUnmappableSourceIsRaised(
        string $property,
        mixed $value,
        string $message
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing the value is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When the property is hydrated with the value */
        $mapper->toObject(type: Choices::class, source: [$property => $value]);
    }

    public function testToObjectWhenNumberHasMoreDigitsThanItsTextThenTheTextIsExact(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a text property is hydrated with a number of seventeen digits */
        $odometer = $mapper->toObject(type: Odometer::class, source: ['distance' => 123456789.12345679]);

        /** @Then the text has every digit */
        self::assertSame('123456789.12345679', $odometer->distance);
    }

    #[DataProvider('unionValuesDataProvider')]
    public function testToObjectWhenUnionReceivesAValueThenItIsKeptOrConvertedWithoutLoss(
        string $property,
        mixed $value,
        mixed $expected
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When the property is hydrated with the value */
        $choices = $mapper->toObject(type: Choices::class, source: [$property => $value]);

        /** @Then the property holds the same value in a type of the union */
        self::assertSame($expected, $choices->{$property});
    }

    public static function unionValuesDataProvider(): array
    {
        return [
            'Number of another member' => ['property' => 'code', 'value' => 5.5, 'expected' => '5.5'],
            'Exact number as a text'   => [
                'property' => 'code',
                'value'    => 1234567890.123456,
                'expected' => '1234567890.123456'
            ],
            'Number out of the range'  => ['property' => 'code', 'value' => 1.0e20, 'expected' => '1.0E+20'],
            'Number at the boundary'   => [
                'property' => 'code',
                'value'    => 9223372036854775808.0,
                'expected' => '9.223372036854776E+18'
            ],
            'Whole number as integer'  => ['property' => 'code', 'value' => 5.0, 'expected' => 5],
            'Text of the union'        => ['property' => 'code', 'value' => '5.5', 'expected' => '5.5'],
            'Boolean as integer'       => ['property' => 'code', 'value' => true, 'expected' => 1],
            'Negative text as boolean' => ['property' => 'level', 'value' => 'no', 'expected' => false],
            'Zero text as integer'     => ['property' => 'level', 'value' => '0', 'expected' => 0],
            'Whole text as integer'    => ['property' => 'level', 'value' => '5.0', 'expected' => 5],
            'Largest integer text'     => [
                'property' => 'level',
                'value'    => '9223372036854775807',
                'expected' => PHP_INT_MAX
            ],
            'Text as integer or list'  => ['property' => 'sizes', 'value' => '5', 'expected' => 5],
            'List of the union'        => ['property' => 'sizes', 'value' => [1], 'expected' => [1]],
            'Text as decimal'          => ['property' => 'ratio', 'value' => '5.5', 'expected' => 5.5],
            'Integer text as decimal'  => ['property' => 'limit', 'value' => '5', 'expected' => 5.0],
            'Decimal as text'          => ['property' => 'label', 'value' => 5.5, 'expected' => '5.5'],
            'Text of a boolean'        => ['property' => 'expiry', 'value' => 'false', 'expected' => false]
        ];
    }

    public static function numbersAsTextDataProvider(): array
    {
        return [
            'Whole number'     => ['number' => 5.0, 'expected' => '5'],
            'Two decimals'     => ['number' => 19.99, 'expected' => '19.99'],
            'Sixteen digits'   => ['number' => 1234567890.123456, 'expected' => '1234567890.123456'],
            'Large exponent'   => ['number' => 1.0e25, 'expected' => '1.0E+25'],
            'Rounded exponent' => ['number' => 1.5e16, 'expected' => '1.5E+16'],
            'Infinite number'  => ['number' => INF, 'expected' => 'INF']
        ];
    }

    public static function unfitUnionValuesDataProvider(): array
    {
        return [
            'Word as boolean'        => [
                'property' => 'level',
                'value'    => 'abc',
                'message'  => 'Text "abc" is not a boolean.'
            ],
            'Fraction as integer'    => [
                'property' => 'level',
                'value'    => '5.5',
                'message'  => 'Text "5.5" is not a boolean.'
            ],
            'Fraction as list'       => [
                'property' => 'sizes',
                'value'    => 5.5,
                'message'  => 'Value "5.5" fits no type of array|int.'
            ],
            'Text as list'           => [
                'property' => 'sizes',
                'value'    => '5.5',
                'message'  => 'Value "5.5" fits no type of array|int.'
            ],
            'Integer out of range'   => [
                'property' => 'sizes',
                'value'    => '9223372036854775808',
                'message'  => 'Value "9223372036854775808" fits no type of array|int.'
            ],
            'Digit as boolean'       => [
                'property' => 'expiry',
                'value'    => '5',
                'message'  => 'Text "5" is not a boolean.'
            ],
            'Date as boolean'        => [
                'property' => 'expiry',
                'value'    => '2024-01-01',
                'message'  => 'Text "2024-01-01" is not a boolean.'
            ],
            'No scalar in the union' => [
                'property' => 'period',
                'value'    => '2024-01-01',
                'message'  => 'Cannot assign string to property'
            ]
        ];
    }
}
