<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Ballot;
use Test\TinyBlocks\Mapper\Models\Fare;
use Test\TinyBlocks\Mapper\Models\Stay;
use Test\TinyBlocks\Mapper\Models\TaxiFare;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\SnakeCase;

final class FactoryKeysTest extends TestCase
{
    #[DataProvider('mappersDataProvider')]
    public function testToObjectWhenKeyIsUnknownThenUnexpectedKeyIsRaised(Mapper $mapper): void
    {
        /** @Given a mapper that builds a stay through its factory and rejects unknown keys */
        $strict = $mapper->rejectingUnknownKeys();

        /** @Then an exception naming the unknown key is raised */
        $this->expectException(UnexpectedKey::class);
        $template = 'Unknown source key "admin" while mapping %s.';
        $this->expectExceptionMessage(sprintf($template, Stay::class));

        /** @When a stay is read with a key that is neither a property nor a parameter */
        $strict->toObject(type: Stay::class, source: ['nights' => 2, 'nightly_rate' => 50, 'admin' => true]);
    }

    #[DataProvider('mappersDataProvider')]
    public function testToObjectWhenMapperIsLenientThenUnknownKeysAreIgnored(Mapper $mapper): void
    {
        /** @Given the source of a stay with an unknown key */
        $source = ['nights' => 2, 'nightly_rate' => 50, 'admin' => true];

        /** @When the stay is read by a mapper that accepts unknown keys */
        $stay = $mapper->toObject(type: Stay::class, source: $source);

        /** @Then the factory builds it from the keys it knows */
        self::assertEquals(Stay::of(nights: 2, nightlyRate: 50), $stay);
    }

    #[DataProvider('mappersDataProvider')]
    public function testToObjectWhenKeyIsAPropertyOutsideTheFactoryThenItIsKnown(Mapper $mapper): void
    {
        /** @Given a mapper that builds a stay through its factory and rejects unknown keys */
        $strict = $mapper->rejectingUnknownKeys();

        /** @And a stay whose total is a property and not a parameter of the factory */
        $original = Stay::of(nights: 2, nightlyRate: 50);

        /** @When the stay is written and read back */
        $rebuilt = $strict->toObject(type: Stay::class, source: $strict->toArray(source: $original));

        /** @Then the rebuilt stay equals the original */
        self::assertEquals($original, $rebuilt);
    }

    #[DataProvider('mappersDataProvider')]
    public function testToObjectWhenKeyIsAParameterOutsideThePropertiesThenItIsKnown(Mapper $mapper): void
    {
        /** @Given a mapper that builds a fare through its factory and rejects unknown keys */
        $strict = $mapper->rejectingUnknownKeys();

        /** @And a fare whose properties belong to the class that the factory picks */
        $original = Fare::of(cents: 900, distance: 12);

        /** @When the fare is written and read back by its abstract type */
        $rebuilt = $strict->toObject(type: Fare::class, source: $strict->toArray(source: $original));

        /** @Then the rebuilt fare equals the original */
        self::assertEquals(new TaxiFare(cents: 900, distance: 12), $rebuilt);
    }

    public function testToObjectWhenTheFactoryTakesTheWholeSourceThenItsKeysAreTheValue(): void
    {
        /** @Given a strict mapper with a registered factory of one parameter */
        $mapper = Mapper::create()
            ->withMapping(type: Ballot::class, mapping: FactoryMethod::using(method: 'of'))
            ->rejectingUnknownKeys();

        /** @When a ballot is read from a map */
        $ballot = $mapper->toObject(type: Ballot::class, source: ['ada' => 3, 'grace' => 4]);

        /** @Then the map is the value of the parameter */
        self::assertEquals(Ballot::of(votes: ['ada' => 3, 'grace' => 4]), $ballot);
    }

    #[DataProvider('mappersDataProvider')]
    public function testToObjectWhenMapperRejectsMissingKeysThenARequiredParameterIsRefused(Mapper $mapper): void
    {
        /** @Given a mapper that builds a stay through its factory and rejects missing keys */
        $strict = $mapper->rejectingMissingKeys();

        /** @Then an exception naming the missing key is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Factory parameter "nights" has no source key "nights".');

        /** @When a stay is read without its nights */
        $strict->toObject(type: Stay::class, source: ['nightly_rate' => 50]);
    }

    #[DataProvider('mappersDataProvider')]
    public function testToObjectWhenMapperRejectsMissingKeysThenTheDefaultOfAParameterIsApplied(Mapper $mapper): void
    {
        /** @Given a mapper that builds a stay through its factory and rejects missing keys */
        $strict = $mapper->rejectingMissingKeys();

        /** @When a stay is read without the rate, which has a default in the factory */
        $stay = $strict->toObject(type: Stay::class, source: ['nights' => 2]);

        /** @Then the default is applied */
        self::assertEquals(Stay::of(nights: 2), $stay);
    }

    public static function mappersDataProvider(): array
    {
        $mapper = Mapper::create()->withNaming(namingStrategy: SnakeCase::create());
        $factory = FactoryMethod::using(method: 'of');

        return [
            'Declared factory'   => [$mapper],
            'Registered factory' => [
                $mapper
                    ->withMapping(type: Fare::class, mapping: $factory)
                    ->withMapping(type: Stay::class, mapping: $factory)
            ]
        ];
    }
}
