<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use LogicException;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Credential;
use Test\TinyBlocks\Mapper\Models\Locker;
use TinyBlocks\Mapper\Layout;
use TinyBlocks\Mapper\Mapper;

final class WriteOnlyPropertyTest extends TestCase
{
    public function testToArrayWhenPropertyCannotBeReadThenItIsLeftOut(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @When an object with a property that has only a set hook is written */
        $array = $mapper->toArray(source: new Locker());

        /** @Then the property that cannot be read is absent */
        self::assertSame(['lock' => 'open'], $array);
    }

    public function testToObjectWhenLayoutColumnIsPresentThenTheHookRuns(): void
    {
        /** @Given a mapper with a Layout on Credential */
        $mapper = Mapper::create()->withMapping(type: Credential::class, mapping: Layout::from(paths: []));

        /** @When the row has the column of the property */
        $credential = $mapper->toObject(type: Credential::class, source: ['hash' => 'abc', 'password' => 'xyz']);

        /** @Then the set hook received the value */
        self::assertSame('zyx', $credential->hash);
    }

    public function testToObjectWhenLayoutColumnIsAbsentThenTheHookDoesNotRun(): void
    {
        /** @Given a mapper with a Layout on Credential */
        $mapper = Mapper::create()->withMapping(type: Credential::class, mapping: Layout::from(paths: []));

        /** @When the row has no column for the property */
        $credential = $mapper->toObject(type: Credential::class, source: ['hash' => 'abc']);

        /** @Then the value of the other property is kept */
        self::assertSame('abc', $credential->hash);
    }

    public function testToArrayWhenTheOnlyPropertyCannotBeReadThenNothingIsWritten(): void
    {
        /** @Given a mapper with default settings */
        $mapper = Mapper::create();

        /** @And an object whose only property has a set hook alone */
        $intercom = new class {
            public string $message {
                set {
                    throw new LogicException('The line is closed.');
                }
            }
        };

        /** @When the object is written */
        $array = $mapper->toArray(source: $intercom);

        /** @Then there is nothing to write */
        self::assertSame([], $array);
    }

    public function testToArrayWhenLayoutHasAPropertyThatCannotBeReadThenItIsLeftOut(): void
    {
        /** @Given a mapper with a Layout on Credential */
        $mapper = Mapper::create()->withMapping(type: Credential::class, mapping: Layout::from(paths: []));

        /** @When a credential is written as a flat row */
        $array = $mapper->toArray(source: new Credential());

        /** @Then the property that cannot be read has no column */
        self::assertSame(['hash' => 'none'], $array);
    }

    public function testToObjectWhenMissingKeysAreRejectedThenThePropertyIsNotRequired(): void
    {
        /** @Given a mapper that rejects missing keys */
        $mapper = Mapper::create()->rejectingMissingKeys();

        /** @When the written form of a credential is read */
        $credential = $mapper->toObject(type: Credential::class, source: ['hash' => 'abc']);

        /** @Then the absent key is not refused */
        self::assertSame('abc', $credential->hash);
    }
}
