<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * The invoice union of `GET /v1/invoices/{id}`, `GET /v1/invoices/external/{externalId}` and `GET /v1/invoices`:
 * an NFS-e (`Invoice`) or a NF-e/NFC-e (`Nfe`), told apart by the `type` field.
 */
final class InvoiceDocument
{
    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): Invoice|Nfe
    {
        return self::isNfe($data) ? Nfe::fromArray($data) : Invoice::fromArray($data);
    }

    /**
     * @param array<mixed> $data raw entity as returned by the API.
     */
    public static function isNfe(array $data): bool
    {
        return ($data['type'] ?? null) === 'nfe' || ($data['type'] ?? null) === 'nfce';
    }
}
