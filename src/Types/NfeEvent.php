<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of a fiscal event of a NF-e or NFC-e: a cancellation (110111) or a correction letter (110110).
 */
final readonly class NfeEvent
{
    use Wire;

    public function __construct(
        public string $id,
        public string $documentId,
        /** `cancellation` or `correction`. */
        public string $type,
        public string $tpEvento,
        /** `nSeqEvento`: 1 for a cancellation, the n-th letter for a correction (at most 20). */
        public int $sequence,
        /** `pending`, `pending_check`, `registered` or `rejected`. */
        public string $status,
        public ?string $text,
        public ?string $protocol,
        public ?string $cStat,
        public ?string $xMotivo,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'id') ?? '',
            self::wireStr($data, 'documentId') ?? '',
            self::wireStr($data, 'type') ?? '',
            self::wireStr($data, 'tpEvento') ?? '',
            self::wireInt($data, 'sequence') ?? 1,
            self::wireStr($data, 'status') ?? '',
            self::wireStr($data, 'text'),
            self::wireStr($data, 'protocol'),
            self::wireStr($data, 'cStat'),
            self::wireStr($data, 'xMotivo'),
            self::wireStr($data, 'createdAt') ?? '',
            self::wireStr($data, 'updatedAt') ?? '',
        );
    }
}
