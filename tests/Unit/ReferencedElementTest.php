<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Unit;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Mapper\Models\Filters;
use Test\TinyBlocks\Mapper\Models\MemberId;
use Test\TinyBlocks\Mapper\Models\MemberIds;
use TinyBlocks\Mapper\Mapper;

final class ReferencedElementTest extends TestCase
{
    public function testToArrayWhenAnObjectIsReferencedThenTheReferenceKeepsIt(): void
    {
        /** @Given a member id */
        $memberId = new MemberId(value: 'm-1');

        /** @And an object whose array refers to it */
        $filters = new Filters(values: ['member' => &$memberId]);

        /** @When the object is written */
        Mapper::create()->toArray(source: $filters);

        /** @Then the member id is still the object */
        self::assertEquals(new MemberId(value: 'm-1'), $memberId);
    }

    public function testToArrayWhenAScalarIsReferencedThenTheWrittenArrayIsACopy(): void
    {
        /** @Given a page number */
        $page = 1;

        /** @And an object whose array refers to it */
        $filters = new Filters(values: ['page' => &$page]);

        /** @And its written form */
        $written = Mapper::create()->toArray(source: $filters);

        /** @When the written form is changed */
        $written['page'] = 2;

        /** @Then the page number is the same */
        self::assertSame([1, 2], [$page, $written['page']]);
    }

    public function testToObjectWhenAnElementIsReferencedThenTheReferenceKeepsIt(): void
    {
        /** @Given the text of a member id */
        $memberId = 'm-1';

        /** @And a source that refers to it */
        $source = ['member' => &$memberId];

        /** @When a collection is read from the source */
        Mapper::create()->toObject(type: MemberIds::class, source: $source);

        /** @Then the text is still the text */
        self::assertSame('m-1', $memberId);
    }
}
