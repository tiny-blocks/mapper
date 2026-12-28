<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DomainException;

final class Credential
{
    public string $hash = 'none';

    public string $password {
        set {
            self::seal(...func_get_args());
        }
    }

    public function seal(string $password): void
    {
        $this->hash = $password === ''
            ? throw new DomainException(message: 'A password cannot be empty.')
            : strrev($password);
    }
}
