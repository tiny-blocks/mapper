<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;

final class ConvertedValueTest extends TestCase
{
    #[DataProvider('refusedValuesDataProvider')]
    public function testToObjectWhenValueFitsNotItsPropertyThenItIsRefused(
        mixed $value,
        object $target,
        string $reason
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception with the reason is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($reason);

        /** @When a class that was never read before is hydrated with the value */
        $mapper->toObject(type: $target::class, source: ['value' => $value, 'label' => 'first']);
    }

    #[DataProvider('convertedValuesDataProvider')]
    public function testToObjectWhenValueHasAnotherNativeTypeThenItsMeaningIsKept(
        mixed $value,
        object $target,
        mixed $expected
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a class that was never read before is hydrated with the value */
        $object = $mapper->toObject(type: $target::class, source: ['value' => $value, 'label' => 'first']);

        /** @Then the property has the same meaning in its own type */
        self::assertSame($expected, get_object_vars($object)['value']);
    }

    public static function refusedValuesDataProvider(): array
    {
        return [
            'null for a class'            => [
                null,
                new class {
                    public string $label = '';

                    public DateTimeImmutable $value;
                },
                'Cannot resolve DateTimeImmutable from null.'
            ],
            'fraction for an integer'     => [
                12.7,
                new class {
                    public string $label = '';

                    public int $value = 0;
                },
                'Number 12.7 is not an integer.'
            ],
            'fraction for a closed union' => [
                1.5,
                new class {
                    public string $label = '';

                    public int|bool $value = 0;
                },
                'Value "1.5" fits no type of int|bool.'
            ]
        ];
    }

    public static function convertedValuesDataProvider(): array
    {
        return [
            'text for a boolean'  => [
                'no',
                new class {
                    public string $label = '';

                    public bool $value = true;
                },
                false
            ],
            'fraction for a text' => [
                0.30000000000000004,
                new class {
                    public string $label = '';

                    public string $value = '';
                },
                '0.30000000000000004'
            ]
        ];
    }
}
