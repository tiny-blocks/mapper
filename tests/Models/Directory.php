<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Directory
{
    public function __construct(public MemberIds $memberIds)
    {
    }

    public static function of(MemberIds $memberIds): Directory
    {
        return new Directory(memberIds: $memberIds);
    }
}
