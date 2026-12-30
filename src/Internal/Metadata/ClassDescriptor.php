<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use Error;
use ReflectionClass;
use ReflectionException;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\TypeName;
use TinyBlocks\Mapper\IterableMappable;

use function array_all;
use function array_any;
use function array_filter;
use function in_array;
use function is_a;
use function is_int;
use function is_null;
use function is_scalar;
use function is_string;
use function sprintf;

final class ClassDescriptor
{
    private ?bool $isAcyclic = null;

    /**
     * @param list<ScalarCodecBinding> $scalarCodecs
     * @param array<string, DeclaredProperty> $declaredProperties
     */
    public function __construct(
        public readonly ValueForm $form,
        public readonly Kind $kind,
        public readonly string $type,
        public readonly ?string $factory,
        public readonly ?ReflectionClass $reflection,
        public readonly ?string $elementType,
        public readonly array $scalarCodecs,
        public readonly ?DeclaredProperty $singleProperty,
        public readonly ?DynamicProperties $dynamicProperties,
        public readonly array $declaredProperties
    ) {
    }

    public function open(array $source): mixed
    {
        return $this->form->open(type: $this->type, source: $source);
    }

    public function isSealed(): bool
    {
        return $this->kind->isLeaf() || $this->reflection?->isFinal();
    }

    public function isAcyclic(string ...$visited): bool
    {
        return $this->isAcyclic ??= match ($this->kind) {
            Kind::OBJECT,
            Kind::WRAPPER     => is_null($this->dynamicProperties)
                && !in_array($this->type, $visited, true)
                && array_all(
                    $this->declaredProperties,
                    fn(DeclaredProperty $property): bool => $property->type->isAcyclic($this->type, ...$visited)
                ),
            Kind::TRAVERSABLE => false,
            default           => true
        };
    }

    public function isAbstract(): bool
    {
        return ($this->reflection?->isAbstract() ?? true);
    }

    public function isOptional(): bool
    {
        return array_all(
            $this->hydratedProperties(),
            static fn(DeclaredProperty $property): bool => $property->isOptional()
        );
    }

    public function newInstance(): object
    {
        if (is_null($this->reflection)) {
            $template = 'Cannot build an instance of %s: it is not a class.';

            throw new UnmappableSource(message: sprintf($template, new TypeName(type: $this->type)->toString()));
        }

        try {
            return $this->reflection->newInstanceWithoutConstructor();
        } catch (Error | ReflectionException $failure) {
            $template = 'Cannot build an instance of %s: %s.';

            throw new UnmappableSource(
                message: sprintf($template, new TypeName(type: $this->type)->toString(), $failure->getMessage()),
                previous: $failure
            );
        }
    }

    public function arrayReading(): ArrayReading
    {
        $isDecodedFromArray = array_any(
            $this->scalarCodecs,
            static fn(ScalarCodecBinding $codec): bool => $codec->accepts(value: [])
        );

        return match (true) {
            $isDecodedFromArray     => ArrayReading::WHOLE,
            $this->kind->isObject() => ArrayReading::NAMED,
            $this->form->isScalar() => ArrayReading::ENCLOSED,
            default                 => ArrayReading::WHOLE
        };
    }

    public function heldProperty(): ?DeclaredProperty
    {
        return $this->kind->isWrapper() ? $this->singleProperty : null;
    }

    public function isCollection(): bool
    {
        return is_a($this->type, IterableMappable::class, true);
    }

    public function acceptsScalar(mixed $value): bool
    {
        return match ($this->kind) {
            Kind::NUMBER      => is_int($value) || is_string($value),
            Kind::NATIVE_TEXT => is_string($value),
            default           => is_scalar($value) && $this->singleProperty?->isComputed() === false
        };
    }

    public function takesAnyArray(): bool
    {
        return $this->arrayReading()->isWhole();
    }

    public function isDecomposable(): bool
    {
        return in_array($this->kind, [Kind::NUMBER, Kind::OBJECT], true) && $this->declaredProperties !== [];
    }

    /** @return array<string, DeclaredProperty> */
    public function writtenProperties(): array
    {
        return array_filter(
            $this->declaredProperties,
            static fn(DeclaredProperty $property): bool => !$property->isWriteOnly()
        );
    }

    /** @return array<string, DeclaredProperty> */
    public function hydratedProperties(): array
    {
        return array_filter(
            $this->declaredProperties,
            static fn(DeclaredProperty $property): bool => !$property->isComputed()
        );
    }
}
