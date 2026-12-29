<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper;

use DateTimeInterface;
use TinyBlocks\Mapper\Internal\DatePrecision;
use TinyBlocks\Mapper\Internal\EmptyObjects;
use TinyBlocks\Mapper\Internal\Source;

/**
 * Per-call serialization options: key preservation, omitted fields, null omission, empty objects, and date precision.
 */
final readonly class Configuration
{
    private function __construct(
        private EmptyObjects $emptyObjects,
        private DatePrecision $datePrecision,
        private array $omittedFields,
        private KeyPreservation $keyPreservation,
        private NullPreservation $nullPreservation
    ) {
    }

    /**
     * Creates the default configuration: keys preserved, nothing omitted, nulls kept, dates written in seconds.
     *
     * @return Configuration The default instance.
     */
    public static function default(): Configuration
    {
        return new Configuration(
            emptyObjects: EmptyObjects::DISCARD,
            datePrecision: DatePrecision::SECONDS,
            omittedFields: [],
            keyPreservation: KeyPreservation::PRESERVE,
            nullPreservation: NullPreservation::KEEP
        );
    }

    /**
     * Tells whether the given field is omitted from serialization.
     *
     * @param string $field The candidate property name.
     * @return bool True when the field is omitted, false otherwise.
     */
    public function omits(string $field): bool
    {
        return array_key_exists($field, $this->omittedFields);
    }

    /**
     * Returns a copy that omits the given properties from serialization.
     *
     * <p>A name applies at every depth: it also drops the property of that name from nested objects.</p>
     *
     * @param string ...$fields The property names to exclude from the output.
     * @return Configuration The new instance.
     */
    public function omitting(string ...$fields): Configuration
    {
        return new Configuration(
            emptyObjects: $this->emptyObjects,
            datePrecision: $this->datePrecision,
            omittedFields: ($this->omittedFields + array_fill_keys($fields, true)),
            keyPreservation: $this->keyPreservation,
            nullPreservation: $this->nullPreservation
        );
    }

    /**
     * Returns the given date as an ISO 8601 string, in the configured precision.
     *
     * @param DateTimeInterface $date The date to write.
     * @return string The date with its offset, in seconds or in microseconds.
     */
    public function formatDate(DateTimeInterface $date): string
    {
        return $date->format($this->datePrecision->format());
    }

    /**
     * Tells whether properties whose value is null are omitted from serialization.
     *
     * @return bool True when null-valued properties are omitted, false otherwise.
     */
    public function omitsNulls(): bool
    {
        return $this->nullPreservation->shouldOmitNulls();
    }

    /**
     * Returns the given iterable with keys arranged per the configured key preservation.
     *
     * <p>An integer key that repeats renumbers the integer keys, so that no value is lost.</p>
     *
     * @param iterable<int|string, mixed> $values The serialized iterable.
     * @return array<int|string, mixed> The values keyed per the configured preservation.
     */
    public function arrangeKeys(iterable $values): array
    {
        return match (true) {
            !$this->keyPreservation->shouldPreserveKeys() => iterator_to_array($values, false),
            is_array($values)                             => $values,
            default                                       => Source::entriesOf(elements: $values)
        };
    }

    /**
     * Returns the given map of fields without the omitted ones.
     *
     * @template TValue
     * @param array<string, TValue> $fields The candidate fields, keyed by property name.
     * @return array<string, TValue> The fields that are serialized.
     */
    public function retainFields(array $fields): array
    {
        return $this->omittedFields === [] ? $fields : array_diff_key($fields, $this->omittedFields);
    }

    /**
     * Returns a copy that omits properties whose value is null from serialization.
     *
     * @return Configuration The new instance.
     */
    public function omittingNulls(): Configuration
    {
        return new Configuration(
            emptyObjects: $this->emptyObjects,
            datePrecision: $this->datePrecision,
            omittedFields: $this->omittedFields,
            keyPreservation: $this->keyPreservation,
            nullPreservation: NullPreservation::OMIT
        );
    }

    /**
     * Returns a copy that discards array keys of iterable content.
     *
     * @return Configuration The new instance.
     */
    public function discardingKeys(): Configuration
    {
        return new Configuration(
            emptyObjects: $this->emptyObjects,
            datePrecision: $this->datePrecision,
            omittedFields: $this->omittedFields,
            keyPreservation: KeyPreservation::DISCARD,
            nullPreservation: $this->nullPreservation
        );
    }

    /**
     * Tells whether an object without fields stays an object in JSON.
     *
     * @return bool True when it is written as <code>{}</code>, false when it is written as <code>[]</code>.
     */
    public function preservesEmptyObjects(): bool
    {
        return $this->emptyObjects->arePreserved();
    }

    /**
     * Tells whether dates are written with their microseconds.
     *
     * @return bool True when the microseconds are written, false when dates are written in seconds.
     */
    public function preservesMicroseconds(): bool
    {
        return $this->datePrecision === DatePrecision::MICROSECONDS;
    }

    /**
     * Returns a copy that writes an object without fields as <code>{}</code> in JSON, instead of <code>[]</code>.
     *
     * <p>It applies to {@see Serializer::toJson()}, to the nested objects, and to a {@see JsonColumn}. An empty array
     * and an empty collection stay <code>[]</code>. In the result of {@see Serializer::toArray()}, a nested object
     * without fields is an empty <code>ArrayObject</code>, which <code>json_encode</code> writes as
     * <code>{}</code>.</p>
     *
     * @return Configuration The new instance.
     */
    public function preservingEmptyObjects(): Configuration
    {
        return new Configuration(
            emptyObjects: EmptyObjects::PRESERVE,
            datePrecision: $this->datePrecision,
            omittedFields: $this->omittedFields,
            keyPreservation: $this->keyPreservation,
            nullPreservation: $this->nullPreservation
        );
    }

    /**
     * Returns a copy that writes dates with their microseconds, such as <code>2026-01-01T10:00:00.123456+00:00</code>.
     *
     * @return Configuration The new instance.
     */
    public function preservingMicroseconds(): Configuration
    {
        return new Configuration(
            emptyObjects: $this->emptyObjects,
            datePrecision: DatePrecision::MICROSECONDS,
            omittedFields: $this->omittedFields,
            keyPreservation: $this->keyPreservation,
            nullPreservation: $this->nullPreservation
        );
    }
}
