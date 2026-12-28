<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Amount;
use Test\TinyBlocks\Mapper\Models\Credential;
use Test\TinyBlocks\Mapper\Models\Currency;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\Owner;
use TinyBlocks\Mapper\Deserializer;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Mapper\Serializer;
use TinyBlocks\Mapper\SnakeCase;
use TinyBlocks\Mapper\Structured;

final class ServiceContractTest extends TestCase
{
    public function testUnserializeWhenMapperRefusesSourcesThenItStillRefusesThem(): void
    {
        /** @Given a mapper that rejects unknown keys */
        $mapper = Mapper::create()->rejectingUnknownKeys();

        /** @And an amount that it has already read */
        $mapper->toObject(type: Amount::class, source: ['amount' => 50, 'currency' => 'BRL']);

        /** @And the mapper restored from its serialized form */
        /** @var Mapper $restored */
        $restored = unserialize(serialize($mapper));

        /** @Then an exception naming the unknown key is raised */
        $this->expectException(UnexpectedKey::class);
        $this->expectExceptionMessage('Unknown source key "note"');

        /** @When a source with an unknown key is read */
        $restored->toObject(type: Amount::class, source: ['amount' => 50, 'currency' => 'BRL', 'note' => 'none']);
    }

    public function testUnserializeWhenMapperWasUsedThenItKeepsItsMappingsAndItsNaming(): void
    {
        /** @Given a mapper with a naming strategy and a mapping */
        $mapper = Mapper::create()
            ->withNaming(namingStrategy: SnakeCase::create())
            ->withMapping(type: MemberId::class, mapping: Structured::create());

        /** @And the owner that it has already written */
        $row = $mapper->toArray(source: new Owner(name: 'Ada', memberId: new MemberId(value: 'm-1')));

        /** @When the mapper is serialized and restored */
        /** @var Mapper $restored */
        $restored = unserialize(serialize($mapper));

        /** @Then it reads what the first one wrote */
        self::assertEquals(
            new Owner(name: 'Ada', memberId: new MemberId(value: 'm-1')),
            $restored->toObject(type: Owner::class, source: $row)
        );

        /** @And it writes the same */
        self::assertSame(
            ['name' => 'Ada', 'member_id' => ['value' => 'm-1']],
            $restored->toArray(source: new Owner(name: 'Ada', memberId: new MemberId(value: 'm-1')))
        );
    }

    public function testUnserializeWhenMapperRefusesInvalidValuesThenItStillRefusesThem(): void
    {
        /** @Given a mapper that rejects invalid values, restored from its serialized form */
        /** @var Mapper $mapper */
        $mapper = unserialize(serialize(Mapper::create()->rejectingInvalidValues()));

        /** @Then the exception of the class arrives as a refused source */
        $this->expectException(UnmappableSource::class);

        /** @When a credential that its class refuses is read */
        $mapper->toObject(type: Credential::class, source: ['password' => '']);
    }

    public function testToObjectWhenMapperIsConsumedThroughTheDeserializerContractThenItBuilds(): void
    {
        /** @Given a consumer that depends only on the Deserializer contract */
        $build = static fn(Deserializer $deserializer): Amount => $deserializer->toObject(
            type: Amount::class,
            source: ['amount' => 50, 'currency' => 'BRL']
        );

        /** @When the mapper is supplied as the Deserializer */
        $amount = $build(Mapper::create());

        /** @Then the consumer receives the built instance */
        self::assertEquals(new Amount(amount: 50, currency: Currency::BRL), $amount);
    }

    public function testToArrayWhenMapperIsConsumedThroughTheSerializerContractThenItSerializes(): void
    {
        /** @Given a consumer that depends only on the Serializer contract */
        $serialize = static fn(Serializer $serializer): array => $serializer->toArray(
            source: new Amount(amount: 50, currency: Currency::BRL)
        );

        /** @When the mapper is supplied as the Serializer */
        $array = $serialize(Mapper::create());

        /** @Then the consumer receives the serialized array */
        self::assertSame(['amount' => 50, 'currency' => 'BRL'], $array);
    }
}
