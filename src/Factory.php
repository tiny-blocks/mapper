<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper;

use Attribute;

/**
 * Declares the public static factory that builds the type on every read, so its rules run without a registered mapping.
 *
 * <p>The parameters of the factory must have the names of the properties, and each one is read from the source by its
 * name. A parameter without a source key takes its default, and a source without the key of a parameter that has no
 * default is refused.</p>
 *
 * <p>A type with a single property is also built from the value alone, whatever the name of the parameter. When that
 * parameter is variadic, the value is a list and each element is read as the type of the parameter.</p>
 *
 * <p>A subclass does not inherit the attribute. Without its own, it is read property by property, and the rules of the
 * factory do not run.</p>
 *
 * <p>The attribute changes only the read. The type is written as it would be without it. A registered mapping for the
 * type, a {@see ScalarCodec}, and {@see IterableMappable::createFrom()} take precedence over this attribute.</p>
 *
 * @see FactoryMethod for the registered equivalent, which keeps the type free of the library.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Factory
{
    public function __construct(public string $method)
    {
    }
}
