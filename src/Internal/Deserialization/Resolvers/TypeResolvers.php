<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use DateTimeImmutable;
use DateTimeInterface;
use TinyBlocks\Mapper\Internal\Deserialization\ObjectBuilders;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\Kind;

use function is_null;

final readonly class TypeResolvers
{
    public function __construct(private Engine $engine)
    {
    }

    public function of(string $type): TypeResolver
    {
        $registry = $this->engine->registry();

        if (!is_null($registry->find(type: $type))) {
            return new MappedResolver(type: $type, engine: $this->engine);
        }

        $descriptor = Descriptors::of(type: $type);
        $isMappedDate = $type === DateTimeInterface::class && !is_null($registry->find(type: DateTimeImmutable::class));

        return match ($descriptor->kind) {
            Kind::PURE_ENUM,
            Kind::BACKED_ENUM  => new EnumResolver(
                type: $type,
                cases: $descriptor->kind->casesOf(type: $type)
            ),
            Kind::DATE_TIME    => $isMappedDate
                ? new MappedDateResolver(dates: new DateTimeResolver(descriptor: $descriptor), engine: $this->engine)
                : new DateTimeResolver(descriptor: $descriptor),
            Kind::SCALAR_CODEC => new ScalarCodecResolver(
                descriptor: $descriptor,
                invalidValues: $this->engine->invalidValues()
            ),
            default            => new ObjectResolver(
                builder: new ObjectBuilders(
                    engine: $this->engine,
                    valueReader: $this->engine->valueReader()
                )->openedBy(descriptor: $descriptor),
                descriptor: $descriptor
            )
        };
    }
}
