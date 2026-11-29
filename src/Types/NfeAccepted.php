<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the answer of issuing (or resubmitting) a NF-e or NFC-e: the note is queued, follow it with `invoices->get()`.
 */
final readonly class NfeAccepted
{
    use Wire;

    public function __construct(
        /** `nfe` or `nfce`. */
        public string $type,
        public string $id,
        public string $status,
        /** True when the same `Idempotency-Key` and body had already created it: nothing new was written. */
        public bool $replayed = false,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'type') ?? '',
            self::wireStr($data, 'id') ?? '',
            self::wireStr($data, 'status') ?? '',
            self::wireBool($data, 'replayed') ?? false,
        );
    }
}
