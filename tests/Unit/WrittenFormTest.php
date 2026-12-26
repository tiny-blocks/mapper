<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\AnnualPlan;
use Test\TinyBlocks\Mapper\Models\Attachment;
use Test\TinyBlocks\Mapper\Models\Elevator;
use Test\TinyBlocks\Mapper\Models\Filters;
use Test\TinyBlocks\Mapper\Models\Floor;
use Test\TinyBlocks\Mapper\Models\Folio;
use Test\TinyBlocks\Mapper\Models\Holder;
use Test\TinyBlocks\Mapper\Models\Labels;
use Test\TinyBlocks\Mapper\Models\Language;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\Moment;
use Test\TinyBlocks\Mapper\Models\Owner;
use Test\TinyBlocks\Mapper\Models\Palette;
use Test\TinyBlocks\Mapper\Models\Preferences;
use Test\TinyBlocks\Mapper\Models\Priority;
use Test\TinyBlocks\Mapper\Models\Reel;
use Test\TinyBlocks\Mapper\Models\Reference;
use Test\TinyBlocks\Mapper\Models\Search;
use Test\TinyBlocks\Mapper\Models\Setting;
use Test\TinyBlocks\Mapper\Models\Station;
use Test\TinyBlocks\Mapper\Models\Token;
use Test\TinyBlocks\Mapper\Models\Trail;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;

final class WrittenFormTest extends TestCase
{
    public function testToObjectWhenSourceIsWrittenJsonThenTheObjectIsRebuilt(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a member id */
        $original = new MemberId(value: 'm-1');

        /** @When the JSON it is written as is read back */
        $rebuilt = $mapper->toObject(type: MemberId::class, source: $mapper->toJson(source: $original));

        /** @Then the rebuilt member id equals the original */
        self::assertEquals($original, $rebuilt);
    }

    #[DataProvider('writtenObjectsDataProvider')]
    public function testToObjectAndToArrayWhenWrittenAloneThenRoundTripIsLossless(object $original): void
    {
        /** @Given a strict mapper */
        $mapper = Mapper::create()->rejectingMissingKeys()->rejectingUnknownKeys();

        /** @And an object written alone */
        $source = $mapper->toArray(source: $original);

        /** @When it is read back */
        $rebuilt = $mapper->toObject(type: $original::class, source: $source);

        /** @Then it was written without the name of its property */
        self::assertIsList($source);

        /** @And the rebuilt object equals the original */
        self::assertEquals($original, $rebuilt);
    }

    #[DataProvider('mapsDataProvider')]
    public function testToObjectWhenPropertyHoldsAMapThenTheWholeSourceIsItsValue(object $original): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an object whose single property holds a map */
        $source = $mapper->toArray(source: $original);

        /** @When the map it is written as is read back */
        $rebuilt = $mapper->toObject(type: $original::class, source: $source);

        /** @Then no entry of the map is lost */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectWhenDateIsReadFromAMapThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing the received value is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage('Cannot build DateTimeImmutable from value of type array.');

        /** @When a date is read from a map */
        $mapper->toObject(type: DateTimeImmutable::class, source: ['at' => '2026-01-01']);
    }

    public function testToObjectWhenNestedValueIsAListThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the property is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map property "memberId" of %s: Missing source key "value"';
        $this->expectExceptionMessage(sprintf($template, Owner::class));

        /** @When an owner is read with a list in the place of the member id */
        $mapper->toObject(type: Owner::class, source: ['name' => 'Ada', 'memberId' => ['m-1']]);
    }

    #[DataProvider('sourcesWithoutValueDataProvider')]
    public function testToObjectWhenSourceLacksTheSingleValueThenUnmappableSourceIsRaised(array $source): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception naming the missing key is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Missing source key "value" while mapping %s.';
        $this->expectExceptionMessage(sprintf($template, MemberId::class));

        /** @When a member id is read from it */
        $mapper->toObject(type: MemberId::class, source: $source);
    }

    public function testToObjectWhenNestedPropertyHoldsAnArrayThenItIsReadFromTheBareArray(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a folio with labels */
        $original = new Folio(title: 'Trip', labels: new Labels(values: ['sea', 'sun']));

        /** @When the folio is written and read back */
        $rebuilt = $mapper->toObject(type: Folio::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt folio equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public function testToObjectWhenManyPropertiesAreReadFromAListThenTheDefaultsAreApplied(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a plan is read from a list with one value */
        $plan = $mapper->toObject(type: AnnualPlan::class, source: ['yearly']);

        /** @Then the value is ignored as an unknown key */
        self::assertSame(1, $plan->seats);
    }

    public function testToObjectWhenSourceIsEmptyThenTheDefaultOfTheSinglePropertyIsApplied(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a language is read from an empty source */
        $language = $mapper->toObject(type: Language::class, source: []);

        /** @Then the code holds its default */
        self::assertSame('en', $language->code);
    }

    public function testToObjectWhenTheSinglePropertyIsComputedThenItsWrittenValueIsIgnored(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a station is read back from the form it is written as */
        $station = $mapper->toObject(type: Station::class, source: $mapper->toArray(source: new Station()));

        /** @Then the code is the computed one */
        self::assertSame('A1', $station->code);
    }

    public function testToObjectWhenEmptySourceAndPropertyDefaultsToAListThenTheDefaultIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When preferences are read from an empty source */
        $preferences = $mapper->toObject(type: Preferences::class, source: []);

        /** @Then the values hold their default */
        self::assertSame(['all'], $preferences->values);
    }

    #[DataProvider('ambiguousTypesDataProvider')]
    public function testToObjectWhenOneValueFitsAsItselfAndAsAListThenUnmappableSourceIsRaised(string $type): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing the ambiguity is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map a list with one value to %s: its property accepts both the value and the list.';
        $this->expectExceptionMessage(sprintf($template, $type));

        /** @When the type is read from a list with one value */
        $mapper->toObject(type: $type, source: ['dark']);
    }

    #[DataProvider('nullableArraysDataProvider')]
    public function testToObjectWhenNullFitsAsItselfAndAsAnElementThenUnmappableSourceIsRaised(object $original): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And the form in which an object without its array is written */
        $source = $mapper->toArray(source: $original);

        /** @Then an exception describing the ambiguity is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot map a list with one value to %s: its property accepts both the value and the list.';
        $this->expectExceptionMessage(sprintf($template, $original::class));

        /** @When it is read back */
        $mapper->toObject(type: $original::class, source: $source);
    }

    public function testToObjectWhenStrictMapperReadsAMapWithoutTheKeyThenUnmappableSourceIsRaised(): void
    {
        /** @Given a mapper that rejects missing keys */
        $mapper = Mapper::create()->rejectingMissingKeys();

        /** @Then an exception naming the missing key is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Missing source key "values" while mapping %s.';
        $this->expectExceptionMessage(sprintf($template, Labels::class));

        /** @When labels are read from a map whose key is misspelled */
        $mapper->toObject(type: Labels::class, source: ['valeus' => ['sea']]);
    }

    #[DataProvider('elementsDataProvider')]
    public function testToObjectWhenTraversableCannotBeBuiltFromElementsThenUnmappableSourceIsRaised(
        array $source
    ): void {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @Then an exception describing what the type lacks is raised */
        $this->expectException(UnmappableSource::class);
        $template = 'Cannot build %s from its elements: it is not an IterableMappable and declares no Factory.';
        $this->expectExceptionMessage(sprintf($template, Reel::class));

        /** @When a reel is read from its elements */
        $mapper->toObject(type: Reel::class, source: $source);
    }

    public static function mapsDataProvider(): array
    {
        return [
            'Array property'                => [new Labels(values: ['first' => 'sea', 'second' => 'sun'])],
            'Untyped value'                 => [new Attachment(content: ['kind' => 'pdf'])],
            'Array property with a default' => [new Preferences(values: ['theme' => 'dark'])]
        ];
    }

    public static function elementsDataProvider(): array
    {
        return [
            'No element'       => [[]],
            'Several elements' => [['f-1', 'f-2']]
        ];
    }

    public static function ambiguousTypesDataProvider(): array
    {
        return [
            'Mixed property'               => [Attachment::class],
            'Union that includes an array' => [Setting::class]
        ];
    }

    public static function nullableArraysDataProvider(): array
    {
        return [
            'Nullable array'           => [new Filters(values: null)],
            'Nullable object of array' => [new Search(labels: null)]
        ];
    }

    public static function writtenObjectsDataProvider(): array
    {
        return [
            'Date'                    => [new DateTimeImmutable('2026-01-01T10:00:00+00:00')],
            'Text'                    => [new MemberId(value: 'm-1')],
            'Union of scalars'        => [new Token(code: 7)],
            'Backed enum'             => [Priority::HIGH],
            'Null'                    => [new Holder(memberId: null)],
            'Text with default'       => [new Language(code: 'pt')],
            'Object holding a date'   => [new Moment(at: new DateTimeImmutable('2026-01-01T10:00:00+00:00'))],
            'Object holding another'  => [new Elevator(floor: new Floor(number: 3))],
            'Scalar codec'            => [Reference::fromText(value: 'alpha')],
            'Codec of one element'    => [Palette::fromColors(colors: ['red'])],
            'Empty list'              => [new Labels(values: [])],
            'Nullable list'           => [new Filters(values: ['sea'])],
            'List of one null'        => [new Labels(values: [null])],
            'List of one element'     => [new Labels(values: ['sea'])],
            'List of one list'        => [new Attachment(content: [['sea']])],
            'List of many elements'   => [new Labels(values: ['sea', 'sun'])],
            'Iterable of one element' => [new Trail(stops: ['sea'])],
            'Mixed list'              => [new Attachment(content: ['sea', 'sun'])]
        ];
    }

    public static function sourcesWithoutValueDataProvider(): array
    {
        return [
            'Empty source'      => [[]],
            'Misspelled key'    => [['valeu' => 'm-1']],
            'Several values'    => [['m-1', 'm-2']],
            'One nested object' => [[['value' => 'm-1']]]
        ];
    }
}
