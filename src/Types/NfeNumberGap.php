<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of a gap in the NF-e or NFC-e numbering of a company and series.
 */
final readonly class NfeNumberGap
{
    use Wire;

    public function __construct(
        public string $companyId,
        public int $series,
        public int $start,
        /** Inclusive: a single number has `start` equal to `end`. */
        public int $end,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'companyId') ?? '',
            self::wireInt($data, 'series') ?? 0,
            self::wireInt($data, 'start') ?? 0,
            self::wireInt($data, 'end') ?? 0,
        );
    }
}
