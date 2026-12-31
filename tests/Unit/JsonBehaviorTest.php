<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\TrainLeg;

final class JsonBehaviorTest extends TestCase
{
    public function testJsonEncodeWhenNestedThenWritesTheSameFormAsToJson(): void
    {
        /** @Given a train leg that writes its own JSON */
        $leg = new TrainLeg(origin: 'GRU', destination: 'LIS');

        /** @When a list holding the leg is encoded */
        $json = json_encode([$leg]);

        /** @Then the leg is written in the form of its own JSON */
        self::assertSame('[{"origin":"GRU","destination":"LIS"}]', $json);
    }

    public function testJsonSerializeWhenJsonIsAnObjectThenReturnsAnAssociativeArray(): void
    {
        /** @Given a train leg that writes its own JSON */
        $leg = new TrainLeg(origin: 'GRU', destination: 'LIS');

        /** @When the value for json_encode is read */
        $fields = $leg->jsonSerialize();

        /** @Then it is an associative array */
        self::assertSame(['origin' => 'GRU', 'destination' => 'LIS'], $fields);
    }
}
