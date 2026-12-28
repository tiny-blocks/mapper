<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Alias;
use Test\TinyBlocks\Mapper\Models\Delivery;
use Test\TinyBlocks\Mapper\Models\FlatTariff;
use Test\TinyBlocks\Mapper\Models\Handle;
use Test\TinyBlocks\Mapper\Models\Headline;
use Test\TinyBlocks\Mapper\Models\MileageTariff;
use Test\TinyBlocks\Mapper\Models\Nickname;
use Test\TinyBlocks\Mapper\Models\Persona;
use Test\TinyBlocks\Mapper\Models\Pin;
use Test\TinyBlocks\Mapper\Models\Playlist;
use Test\TinyBlocks\Mapper\Models\Point;
use Test\TinyBlocks\Mapper\Models\Quote;
use Test\TinyBlocks\Mapper\Models\Recipient;
use Test\TinyBlocks\Mapper\Models\Tariff;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\FactoryMethod;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Structured;
use TinyBlocks\Mapper\Subtype;

final class RulePairTest extends TestCase
{
    #[DataProvider('pairsDataProvider')]
    public function testToObjectAndToArrayWhenRulesMeetThenRoundTripIsLossless(Mapper $mapper, object $original): void
    {
        /** @Given a mapper with registered rules */
        /** @And the array it writes for an object */
        $written = $mapper->toArray(source: $original);

        /** @When the array is read back */
        $rebuilt = $mapper->toObject(type: $original::class, source: $written);

        /** @Then the rebuilt object equals the original */
        self::assertEquals($original, $rebuilt);
    }

    #[DataProvider('pairsDataProvider')]
    public function testToObjectWhenStrictMapperReadsItsOwnOutputThenRoundTripIsLossless(
        Mapper $mapper,
        object $original
    ): void {
        /** @Given a mapper with registered rules that also refuses unknown and missing keys */
        $strict = $mapper->rejectingUnknownKeys()->rejectingMissingKeys();

        /** @When the array it writes for an object is read back */
        $rebuilt = $strict->toObject(type: $original::class, source: $strict->toArray(source: $original));

        /** @Then the rebuilt object equals the original */
        self::assertEquals($original, $rebuilt);
    }

    public static function pairsDataProvider(): array
    {
        $rules = [
            'Layout'                => Layout::from(paths: []),
            'Structured'            => Structured::create(),
            'FactoryMethod'         => FactoryMethod::using(method: 'of'),
            'Layout with a factory' => Layout::from(paths: [], factory: 'of')
        ];
        $originals = [
            'text'                        => new Handle(value: 'ada'),
            'null'                        => new Nickname(value: null),
            'list'                        => new Playlist(tracks: ['intro', 'outro']),
            'empty list'                  => new Playlist(tracks: []),
            'list with one value'         => new Playlist(tracks: ['intro']),
            'object with many properties' => new Pin(point: new Point(latitude: 1, longitude: 2)),
            'object with one property'    => new Recipient(handle: new Handle(value: 'ada')),
            'factory with one parameter'  => new Headline(slug: 'news', title: 'News')
        ];
        $delivery = new Delivery(
            pin: new Pin(point: new Point(latitude: 1, longitude: 2)),
            code: 'd-1',
            playlist: new Playlist(tracks: ['intro', 'outro']),
            nickname: new Nickname(value: 'ada'),
            recipient: new Recipient(handle: new Handle(value: 'ada'))
        );
        $quote = new Quote(code: 'q-1', tariff: new FlatTariff(cents: 5));
        $cases = Subtype::by(field: 'type', types: [FlatTariff::class, MileageTariff::class]);
        $tariffs = Mapper::create()->withMapping(type: Tariff::class, mapping: $cases);
        $pairs = [
            'Layout on both levels, with a renamed column'     => [
                Mapper::create()
                    ->withMapping(type: Pin::class, mapping: Layout::from(paths: []))
                    ->withMapping(type: Point::class, mapping: Layout::from(paths: ['latitude' => 'lat'])),
                $originals['object with many properties']
            ],
            'Layout with a factory below a Layout'             => [
                Mapper::create()
                    ->withMapping(type: Pin::class, mapping: Layout::from(paths: []))
                    ->withMapping(
                        type: Point::class,
                        mapping: Layout::from(paths: ['latitude' => 'lat'], factory: 'of')
                    ),
                $originals['object with many properties']
            ],
            'Structured below an object with one property'     => [
                Mapper::create()->withMapping(type: Handle::class, mapping: Structured::create()),
                $originals['object with one property']
            ],
            'Codec that writes an array below such an object'  => [
                Mapper::create()->withMapping(type: Handle::class, mapping: Codec::from(
                    decode: static fn(array $parts): Handle => new Handle(value: implode('', $parts)),
                    encode: static fn(Handle $handle): array => str_split($handle->value)
                )),
                $originals['object with one property']
            ],
            'Structured below two such objects'                => [
                Mapper::create()->withMapping(type: Nickname::class, mapping: Structured::create()),
                new Persona(alias: new Alias(nickname: new Nickname(value: 'ada')))
            ],
            'Codec below a FactoryMethod'                      => [
                Mapper::create()
                    ->withMapping(type: Recipient::class, mapping: FactoryMethod::using(method: 'of'))
                    ->withMapping(type: Handle::class, mapping: Codec::from(
                        decode: static fn(string $name): Handle => new Handle(value: strrev($name)),
                        encode: static fn(Handle $handle): string => strrev($handle->value)
                    )),
                $originals['object with one property']
            ],
            'Subtype and a property typed as the case'         => [$tariffs, $quote],
            'Subtype, FactoryMethod on the case'               => [
                $tariffs->withMapping(type: FlatTariff::class, mapping: FactoryMethod::using(method: 'of')),
                $quote
            ],
            'Subtype, Structured on the case'                  => [
                $tariffs->withMapping(type: FlatTariff::class, mapping: Structured::create()),
                $quote
            ],
            'Subtype, FactoryMethod on the case, and a Layout' => [
                $tariffs
                    ->withMapping(type: Quote::class, mapping: Layout::from(paths: []))
                    ->withMapping(type: FlatTariff::class, mapping: FactoryMethod::using(method: 'of')),
                $quote
            ]
        ];

        foreach ($rules as $rule => $mapping) {
            $everywhere = array_reduce(
                [Pin::class, Point::class, Handle::class, Playlist::class, Nickname::class, Recipient::class],
                static fn(Mapper $mapper, string $type): Mapper => $mapper->withMapping(type: $type, mapping: $mapping),
                Mapper::create()
            );
            $template = '%s on every nested type';
            $pairs[sprintf($template, $rule)] = [$everywhere, $delivery];

            foreach ($originals as $form => $original) {
                $template = '%s on a type that holds: %s';
                $pairs[sprintf($template, $rule, $form)] = [
                    Mapper::create()->withMapping(type: $original::class, mapping: $mapping),
                    $original
                ];
            }
        }

        return $pairs;
    }
}
