<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of a favorite service of a company.
 */
final readonly class ServiceFavorite
{
    use Wire;

    public function __construct(
        public ?int $amountCents,
        public string $companyId,
        public string $createdAt,
        public string $description,
        public string $id,
        public string $label,
        public ?string $municipalityCode,
        public string $serviceCode,
        public string $tenantId,
        /** `service` or `product`. */
        public string $kind = 'service',
        /** Product fields (`kind` `product`): the item code, GTIN, NCM, CEST, CFOP, unit, price, CSOSN and origin. */
        public ?string $code = null,
        public ?string $gtin = null,
        public ?string $ncm = null,
        public ?string $cest = null,
        public ?string $cfop = null,
        public ?string $unit = null,
        public ?float $unitPrice = null,
        public ?string $csosn = null,
        public ?int $origin = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireInt($data, 'amountCents'),
            self::wireStr($data, 'companyId') ?? '',
            self::wireStr($data, 'createdAt') ?? '',
            self::wireStr($data, 'description') ?? '',
            self::wireStr($data, 'id') ?? '',
            self::wireStr($data, 'label') ?? '',
            self::wireStr($data, 'municipalityCode'),
            self::wireStr($data, 'serviceCode') ?? '',
            self::wireStr($data, 'tenantId') ?? '',
            self::wireStr($data, 'kind') ?? 'service',
            self::wireStr($data, 'code'),
            self::wireStr($data, 'gtin'),
            self::wireStr($data, 'ncm'),
            self::wireStr($data, 'cest'),
            self::wireStr($data, 'cfop'),
            self::wireStr($data, 'unit'),
            self::wireFloat($data, 'unitPrice'),
            self::wireStr($data, 'csosn'),
            self::wireInt($data, 'origin'),
        );
    }
}
