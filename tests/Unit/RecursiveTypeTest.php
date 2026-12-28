<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use ArrayIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Anchor;
use Test\TinyBlocks\Mapper\Models\Answer;
use Test\TinyBlocks\Mapper\Models\Door;
use Test\TinyBlocks\Mapper\Models\Folder;
use Test\TinyBlocks\Mapper\Models\Folders;
use Test\TinyBlocks\Mapper\Models\Layover;
use Test\TinyBlocks\Mapper\Models\Question;
use Test\TinyBlocks\Mapper\Models\Solution;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\FactoryMethod;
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

    public function testToObjectWhenDateHoldsACircularTypeThenItIsReadFromItsText(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When a layover is read, whose date class has a property that leads back to itself */
        $layover = $mapper->toObject(
            type: Layover::class,
            source: ['city' => 'Rome', 'boarding' => '2026-01-01T10:00:00+00:00']
        );

        /** @Then the date is built from the text */
        self::assertSame('2026-01-01T10:00:00+00:00', $layover->boarding->format(DATE_ATOM));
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

    #[DataProvider('sourcesDataProvider')]
    public function testToObjectWhenSourceOfACircularTypeIsNestedThenEachLevelIsRead(
        Mapper $mapper,
        mixed $source,
        object $expected
    ): void {
        /** @Given a type whose only property leads back to itself */
        /** @When it is read from a nested source */
        $object = $mapper->toObject(type: $expected::class, source: $source);

        /** @Then each level is an object */
        self::assertEquals($expected, $object);
    }

    #[DataProvider('scalarsDataProvider')]
    public function testToObjectWhenScalarArrivesForACircularTypeThenUnmappableSourceIsRaised(
        string $type,
        Mapper $mapper,
        array $source,
        string $message
    ): void {
        /** @Given a type whose only property leads back to itself */
        /** @Then an exception naming the place of the scalar is raised */
        $this->expectException(UnmappableSource::class);
        $this->expectExceptionMessage($message);

        /** @When a scalar arrives for that property */
        $mapper->toObject(type: $type, source: $source);
    }

    public static function scalarsDataProvider(): array
    {
        $mapper = Mapper::create();
        $folder = 'Cannot map property "parent" of Test\TinyBlocks\Mapper\Models\Folder: '
            . 'Cannot resolve Test\TinyBlocks\Mapper\Models\Folder from value of type %s.';
        $answer = 'Cannot map property "question" of Test\TinyBlocks\Mapper\Models\Answer: '
            . 'Cannot resolve Test\TinyBlocks\Mapper\Models\Question from value of type %s.';

        return [
            'A text for a type that holds itself'      => [
                'type'    => Folder::class,
                'mapper'  => $mapper,
                'source'  => ['parent' => 'root'],
                'message' => sprintf($folder, 'string')
            ],
            'An integer for a type that holds itself'  => [
                'type'    => Folder::class,
                'mapper'  => $mapper,
                'source'  => ['parent' => 5],
                'message' => sprintf($folder, 'int')
            ],
            'A text for types that hold each other'    => [
                'type'    => Answer::class,
                'mapper'  => $mapper,
                'source'  => ['question' => 'why'],
                'message' => sprintf($answer, 'string')
            ],
            'A number for types that hold each other'  => [
                'type'    => Answer::class,
                'mapper'  => $mapper,
                'source'  => ['question' => 5],
                'message' => sprintf($answer, 'int')
            ],
            'An integer in a list'                     => [
                'type'    => Folders::class,
                'mapper'  => $mapper,
                'source'  => [['parent' => null], 5],
                'message' => 'Cannot map element "1" of Test\TinyBlocks\Mapper\Models\Folders: '
                    . 'Cannot resolve Test\TinyBlocks\Mapper\Models\Folder from value of type int.'
            ],
            'A text for a type that is traversable'    => [
                'type'    => Anchor::class,
                'mapper'  => $mapper,
                'source'  => ['weight' => 9, 'chain' => 'iron'],
                'message' => 'Cannot map property "chain" of Test\TinyBlocks\Mapper\Models\Anchor: '
                    . 'Cannot resolve Test\TinyBlocks\Mapper\Models\Chain from value of type string.'
            ],
            'A text for a type built from another'     => [
                'type'    => Door::class,
                'mapper'  => $mapper,
                'source'  => ['key' => 'gold'],
                'message' => 'Cannot map property "key" of Test\TinyBlocks\Mapper\Models\Door: '
                    . 'Cannot resolve Test\TinyBlocks\Mapper\Models\DoorKey from value of type string.'
            ],
            'A text for a declared factory'            => [
                'type'    => Solution::class,
                'mapper'  => $mapper,
                'source'  => ['riddle' => 'why'],
                'message' => 'Cannot map property "riddle" of Test\TinyBlocks\Mapper\Models\Solution: '
                    . 'Cannot resolve Test\TinyBlocks\Mapper\Models\Riddle from value of type string.'
            ],
            'A text for a registered factory'          => [
                'type'    => Folder::class,
                'mapper'  => $mapper->withMapping(
                    type: Folder::class,
                    mapping: FactoryMethod::using(method: 'of')
                ),
                'source'  => ['parent' => 'root'],
                'message' => 'Cannot map factory parameter "parent": '
                    . 'Cannot resolve Test\TinyBlocks\Mapper\Models\Folder from value of type string.'
            ]
        ];
    }

    public static function sourcesDataProvider(): array
    {
        $mapper = Mapper::create();
        $folder = new Folder(parent: new Folder(parent: null));

        return [
            'A null for a type that holds itself'        => [
                'mapper'   => $mapper,
                'source'   => ['parent' => null],
                'expected' => new Folder(parent: null)
            ],
            'A null for types that hold each other'      => [
                'mapper'   => $mapper,
                'source'   => ['question' => null],
                'expected' => new Answer(question: null)
            ],
            'Types that hold each other'                 => [
                'mapper'   => $mapper,
                'source'   => ['question' => ['answer' => ['question' => null]]],
                'expected' => new Answer(question: new Question(answer: new Answer(question: null)))
            ],
            'A list'                                     => [
                'mapper'   => $mapper,
                'source'   => [['parent' => ['parent' => null]], ['parent' => null]],
                'expected' => Folders::createFrom(elements: [$folder, new Folder(parent: null)])
            ],
            'An iterable'                                => [
                'mapper'   => $mapper,
                'source'   => new ArrayIterator(['parent' => new ArrayIterator(['parent' => null])]),
                'expected' => $folder
            ],
            'A registered factory that takes the type'   => [
                'mapper'   => $mapper->withMapping(
                    type: Folder::class,
                    mapping: FactoryMethod::using(method: 'of')
                ),
                'source'   => ['parent' => ['parent' => null]],
                'expected' => $folder
            ],
            'A scalar for a mapping that ends the chain' => [
                'mapper'   => $mapper->withMapping(type: Question::class, mapping: Codec::from(
                    decode: static fn(string $text): Question => new Question(answer: null),
                    encode: static fn(Question $question): string => 'why'
                )),
                'source'   => ['question' => 'why'],
                'expected' => new Answer(question: new Question(answer: null))
            ]
        ];
    }
}
