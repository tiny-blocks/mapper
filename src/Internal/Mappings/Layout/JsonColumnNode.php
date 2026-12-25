<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings\Layout;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Json;
use TinyBlocks\Mapper\Internal\MissingKeys;

final readonly class JsonColumnNode implements LayoutNode
{
    public function __construct(private string $column)
    {
    }

    public function read(array $row, MissingKeys $missingKeys): mixed
    {
        $raw = ($row[$this->column] ?? null);

        try {
            return is_string($raw) ? Json::decode(payload: $raw) : $raw;
        } catch (UnmappableSource $failure) {
            $template = 'Cannot read column "%s": %s';

            throw new UnmappableSource(
                message: sprintf($template, $this->column, $failure->getMessage()),
                previous: $failure
            );
        }
    }

    public function write(mixed $value, Context $context): array
    {
        $written = $context->write(value: $value);

        return is_null($written)
            ? $context->nullColumn(column: $this->column)
            : [$this->column => Json::encode(value: $written)];
    }

    public function columns(): array
    {
        return [$this->column];
    }

    public function isNullIn(array $row): bool
    {
        return !isset($row[$this->column]);
    }

    public function isPresentIn(array $row): bool
    {
        return array_key_exists($this->column, $row);
    }
}
