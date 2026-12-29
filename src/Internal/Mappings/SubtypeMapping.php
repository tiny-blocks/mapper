<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use Closure;
use TinyBlocks\Mapper\Exceptions\InvalidSubtypeCase;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\ReceivedValue;
use TinyBlocks\Mapper\Internal\Source;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;

final readonly class SubtypeMapping implements Mapping
{
    /**
     * @param array<int|string, string> $cases
     * @param (Closure(): object)|null $default
     */
    public function __construct(private array $cases, private string $field, private ?Closure $default)
    {
    }

    public function read(mixed $source, MappingContext $context): object
    {
        $engineContext = Context::cast(context: $context);
        $entries = Source::normalize(source: $source);
        $concrete = $this->caseIn(entries: $entries);

        if (!is_null($concrete)) {
            return $engineContext->registry()->caseOf(type: $concrete)->readCase(
                type: $concrete,
                context: $engineContext,
                entries: $this->unmarked(type: $concrete, context: $engineContext, entries: $entries)
            );
        }

        if (!is_null($this->default)) {
            return ($this->default)();
        }

        $value = new ReceivedValue(value: ($entries[$this->field] ?? null))->toString();
        $template = 'No subtype case matches value "%s" for field "%s".';

        throw new UnknownSubtype(message: sprintf($template, $value, $this->field));
    }

    public function write(object $subject, MappingContext $context): mixed
    {
        $engineContext = Context::cast(context: $context);
        $serialized = (array) $engineContext->reflectionWrite(subject: $subject);
        $exact = array_search($subject::class, $this->cases, true);
        $caseValue = $exact === false
            ? array_find_key($this->cases, static fn(mixed $caseClass): bool => $subject instanceof $caseClass)
            : $exact;

        if (is_null($caseValue)) {
            $template = 'No subtype case matches concrete class %s for field "%s".';

            throw new UnknownSubtype(message: sprintf($template, get_debug_type($subject), $this->field));
        }

        $serialized[$this->field] = $caseValue;

        return $serialized;
    }

    public function caseIn(array $entries): ?string
    {
        $value = ($entries[$this->field] ?? null);

        return is_string($value) || is_int($value) ? ($this->cases[$value] ?? null) : null;
    }

    public function covers(string $type): bool
    {
        return in_array($type, $this->cases, true);
    }

    public function unmarked(string $type, Context $context, array $entries): array
    {
        return in_array($this->field, $context->sourceKeys(type: $type), true)
            ? $entries
            : array_diff_key($entries, array_flip([$this->field]));
    }

    public function isMarkedIn(array $entries): bool
    {
        return array_key_exists($this->field, $entries);
    }

    public function ensureCasesAreSubtypesOf(string $root): void
    {
        foreach ($this->cases as $value => $class) {
            if (!is_a($class, $root, true)) {
                $template = 'Subtype case "%s" maps %s, which is not a subtype of %s.';

                throw new InvalidSubtypeCase(message: sprintf($template, $value, $class, $root));
            }
        }
    }
}
