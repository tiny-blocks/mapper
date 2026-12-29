<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Json;
use TinyBlocks\Mapper\Internal\Refusal;
use TinyBlocks\Mapper\Internal\Source;

/**
 * Implements {@see Mappable} by reflection, for a class that maps itself.
 *
 * <p>The keys are the names of the properties, and no registered mapping applies. The properties are read and written
 * one by one, so {@see ScalarCodec} and {@see IterableMappable::createFrom()} are not used for the class itself. Map a
 * class that has them with a {@see Mapper}.</p>
 */
trait MappableBehavior
{
    public static function buildFrom(string|iterable $source): static
    {
        $instance = Engine::identity()->reflectionRead(
            type: static::class,
            source: Source::normalize(source: $source)
        );

        return $instance instanceof static
            ? $instance
            : throw Refusal::ofType(type: static::class)->ofUnrelated(instance: $instance);
    }

    /**
     * Returns the object as a JSON string.
     *
     * @param Configuration|null $configuration Per-call output options. Defaults to {@see Configuration::default()}.
     * @return string The JSON representation.
     */
    public function toJson(?Configuration $configuration = null): string
    {
        $entries = $this->toArray(configuration: $configuration);

        return Json::encode(
            value: $entries === []
                ? Engine::identity()->emptyFormOf(subject: $this, configuration: $configuration)
                : $entries
        );
    }

    /**
     * Returns the object as an array.
     *
     * @param Configuration|null $configuration Per-call output options. Defaults to {@see Configuration::default()}.
     * @return array<int|string, mixed> The array representation, with nested objects and collections resolved.
     */
    public function toArray(?Configuration $configuration = null): array
    {
        return (array) Engine::identity()->reflectionWrite(subject: $this, configuration: $configuration);
    }
}
