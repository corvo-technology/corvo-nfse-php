<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the dry-run of a NF-e or NFC-e (`POST /v1/invoices/validate`).
 */
final readonly class NfeValidation
{
    use Wire;

    public function __construct(
        public bool $valid,
        /** The key the next note would get (the number is only read, not reserved). */
        public string $accessKeyPreview,
        /** The preview XML, only with `includeXml`. */
        public ?string $xml = null,
        /** @var array<mixed> list of `{code, message}`, when the note would pass the yearly MEI limit. */
        public array $warnings = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireBool($data, 'valid') ?? false,
            self::wireStr($data, 'accessKeyPreview') ?? '',
            self::wireStr($data, 'xml'),
            self::wireArr($data, 'warnings'),
        );
    }
}
