<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Handle;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Mapper;

final class CodecListTest extends TestCase
{
    #[DataProvider('codecsDataProvider')]
    public function testToObjectWhenAListHoldsOneValueThenDecodeReceivesWhatItAccepts(
        Closure $decode,
        array $source,
        string $expected
    ): void {
        /** @Given a mapper with a Codec for Handle */
        $mapper = Mapper::create()->withMapping(type: Handle::class, mapping: Codec::from(
            decode: $decode,
            encode: static fn(Handle $handle): string => $handle->value
        ));

        /** @When a list is read */
        $handle = $mapper->toObject(type: Handle::class, source: $source);

        /** @Then the closure received the value for a scalar parameter, and the list for any other */
        self::assertSame($expected, $handle->value);
    }

    public static function codecsDataProvider(): array
    {
        $scalar = static fn(string $name): Handle => new Handle(value: $name);

        return [
            'scalar parameter'                   => [$scalar, ['ada'], 'ada'],
            'scalar parameter, nullable'         => [
                static fn(?string $name): Handle => new Handle(value: ($name ?? 'nobody')),
                [null],
                'nobody'
            ],
            'array parameter'                    => [
                static fn(array $names): Handle => new Handle(value: json_encode($names)),
                ['ada'],
                '["ada"]'
            ],
            'parameter without a type'           => [
                static fn($names): Handle => new Handle(value: json_encode($names)),
                ['ada'],
                '["ada"]'
            ],
            'parameter that also takes an array' => [
                static fn(string|array $names): Handle => new Handle(value: json_encode($names)),
                ['ada'],
                '["ada"]'
            ],
            'closure without a parameter'        => [
                static fn(): Handle => new Handle(value: 'nobody'),
                ['ada'],
                'nobody'
            ]
        ];
    }
}
