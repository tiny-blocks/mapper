<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use ReflectionClass;
use ReflectionException;
use TinyBlocks\Mapper\Exceptions\InvalidSubtypeCase;
use TinyBlocks\Mapper\NamingStrategy;

final readonly class DerivedCases
{
    private function __construct(public array $classes)
    {
    }

    public static function from(array $types, NamingStrategy $naming): DerivedCases
    {
        $classes = [];

        foreach ($types as $type) {
            try {
                $value = $naming->toSourceKey(new ReflectionClass(objectOrClass: $type)->getShortName());
            } catch (ReflectionException $failure) {
                $template = 'Subtype %s does not exist.';

                throw new InvalidSubtypeCase(message: sprintf($template, $type), previous: $failure);
            }

            if (array_key_exists($value, $classes)) {
                $template = 'Subtype value "%s" is derived from more than one type (%s and %s).';

                throw new InvalidSubtypeCase(message: sprintf($template, $value, $classes[$value], $type));
            }

            $classes[$value] = $type;
        }

        return new DerivedCases(classes: $classes);
    }
}
