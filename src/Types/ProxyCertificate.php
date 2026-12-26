<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of an office (proxy) certificate (`/certificates`). The last two fields only come from a replacement.
 */
final readonly class ProxyCertificate
{
    use Wire;

    public function __construct(
        public string $id,
        public string $purpose,
        /** `active`, `expired` or `revoked` (open string). */
        public string $status,
        public string $serialNumber,
        public string $issuer,
        public string $validFrom,
        public string $validUntil,
        /** Name of the holder, never the CPF or CNPJ. */
        public string $holderName,
        /** `cpf`, `cnpj` or `unknown`. */
        public string $holderKind,
        public int $companiesCount,
        public string $createdAt,
        /** How many companies moved to the new certificate. */
        public ?int $movedCompanies,
        /** True when the new certificate belongs to a different holder. */
        public ?bool $holderChanged,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'id') ?? '',
            self::wireStr($data, 'purpose') ?? '',
            self::wireStr($data, 'status') ?? '',
            self::wireStr($data, 'serialNumber') ?? '',
            self::wireStr($data, 'issuer') ?? '',
            self::wireStr($data, 'validFrom') ?? '',
            self::wireStr($data, 'validUntil') ?? '',
            self::wireStr($data, 'holderName') ?? '',
            self::wireStr($data, 'holderKind') ?? '',
            self::wireInt($data, 'companiesCount') ?? 0,
            self::wireStr($data, 'createdAt') ?? '',
            self::wireInt($data, 'movedCompanies'),
            self::wireBool($data, 'holderChanged'),
        );
    }
}
