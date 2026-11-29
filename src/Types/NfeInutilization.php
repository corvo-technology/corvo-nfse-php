<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of a request to void a range of NF-e or NFC-e numbers.
 */
final readonly class NfeInutilization
{
    use Wire;

    public function __construct(
        public string $id,
        public string $companyId,
        public string $environment,
        /** 55 or 65. */
        public int $model,
        public int $series,
        public int $start,
        public int $end,
        public string $justification,
        /** `pending`, `homologada` (the SEFAZ voided the range) or `rejected` (the range is free again). */
        public string $status,
        public ?string $protocol,
        public ?string $cStat,
        public ?string $xMotivo,
        public string $createdAt,
        public string $updatedAt,
        public bool $replayed = false,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'id') ?? '',
            self::wireStr($data, 'companyId') ?? '',
            self::wireStr($data, 'environment') ?? '',
            self::wireInt($data, 'model') ?? 55,
            self::wireInt($data, 'series') ?? 0,
            self::wireInt($data, 'start') ?? 0,
            self::wireInt($data, 'end') ?? 0,
            self::wireStr($data, 'justification') ?? '',
            self::wireStr($data, 'status') ?? '',
            self::wireStr($data, 'protocol'),
            self::wireStr($data, 'cStat'),
            self::wireStr($data, 'xMotivo'),
            self::wireStr($data, 'createdAt') ?? '',
            self::wireStr($data, 'updatedAt') ?? '',
            self::wireBool($data, 'replayed') ?? false,
        );
    }
}
