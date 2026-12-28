<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;
use TinyBlocks\Mapper\Internal\Metadata\Kind;

final readonly class KeyPolicy
{
    private function __construct(public MissingKeys $missingKeys, public UnknownKeys $unknownKeys)
    {
    }

    public static function lenient(): KeyPolicy
    {
        return new KeyPolicy(missingKeys: MissingKeys::ACCEPT, unknownKeys: UnknownKeys::ACCEPT);
    }

    public function complete(
        string $key,
        object $instance,
        DeclaredProperty $property,
        ClassDescriptor $descriptor
    ): void {
        if ($property->isOptional()) {
            $property->complete(instance: $instance);

            return;
        }

        $missingKeys = $descriptor->kind === Kind::WRAPPER ? MissingKeys::REJECT : $this->missingKeys;
        $missingKeys->report(key: $key, type: $descriptor->type);
    }

    public function isLenient(): bool
    {
        return $this->missingKeys === MissingKeys::ACCEPT && $this->unknownKeys === UnknownKeys::ACCEPT;
    }

    public function rejectingMissing(): KeyPolicy
    {
        return new KeyPolicy(missingKeys: MissingKeys::REJECT, unknownKeys: $this->unknownKeys);
    }

    public function rejectingUnknown(): KeyPolicy
    {
        return new KeyPolicy(missingKeys: $this->missingKeys, unknownKeys: UnknownKeys::REJECT);
    }
}
