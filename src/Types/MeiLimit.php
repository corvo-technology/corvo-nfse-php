<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the yearly MEI limit. When `applicable` is false only `year` comes with it.
 */
final readonly class MeiLimit
{
    use Wire;

    public function __construct(
        public bool $applicable,
        public int $year,
        public ?float $limit,
        public ?float $toleranceLimit,
        public ?float $remaining,
        public ?float $percentUsed,
        /** True in the year the company opened. */
        public ?bool $proportional,
        public ?string $openingDate,
        /** `ok`, `near`, `exceeded` or `tolerance_exceeded` (open string). */
        public ?string $status,
        /** @var array<mixed>|null `{total, corvo, portal, manual}` in reais. */
        public ?array $revenue,
        public ?string $note,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireBool($data, 'applicable') ?? false,
            self::wireInt($data, 'year') ?? 0,
            self::wireFloat($data, 'limit'),
            self::wireFloat($data, 'toleranceLimit'),
            self::wireFloat($data, 'remaining'),
            self::wireFloat($data, 'percentUsed'),
            self::wireBool($data, 'proportional'),
            self::wireStr($data, 'openingDate'),
            self::wireStr($data, 'status'),
            is_array($data['revenue'] ?? null) ? $data['revenue'] : null,
            self::wireStr($data, 'note'),
        );
    }
}
