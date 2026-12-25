<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Answer;
use Test\TinyBlocks\Mapper\Models\Folder;
use Test\TinyBlocks\Mapper\Models\Question;
use TinyBlocks\Mapper\Mapper;

final class RecursiveTypeTest extends TestCase
{
    public function testToArrayWhenTypeHoldsItselfThenTheObjectShapeIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a folder inside another is serialized */
        $array = $mapper->toArray(source: new Folder(parent: new Folder(parent: null)));

        /** @Then each level keeps its key */
        self::assertSame(['parent' => ['parent' => null]], $array);
    }

    public function testToArrayWhenTypesHoldEachOtherThenTheObjectShapeIsKept(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a question answered by a question is serialized */
        $array = $mapper->toArray(source: new Question(answer: new Answer(question: new Question(answer: null))));

        /** @Then each level keeps its key */
        self::assertSame(['answer' => ['question' => ['answer' => null]]], $array);
    }

    public function testToObjectAndToArrayWhenTypeHoldsItselfThenRoundTripIsLossless(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And a folder inside another */
        $original = new Folder(parent: new Folder(parent: null));

        /** @When the folder is serialized and rebuilt */
        $rebuilt = $mapper->toObject(type: Folder::class, source: $mapper->toArray(source: $original));

        /** @Then the rebuilt folder equals the original */
        self::assertEquals($original, $rebuilt);
    }
}
