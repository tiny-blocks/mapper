<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;

final class Boarding extends DateTimeImmutable
{
    public ?Folder $folder = null;
}
