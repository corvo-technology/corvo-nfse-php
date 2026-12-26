<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of a marketplace saved for a company (NF-e intermediary).
 */
final readonly class NfeMarketplace
{
    use Wire;

    public function __construct(
        public string $id,
        public string $companyId,
        public string $name,
        /** 14 characters, without punctuation. */
        public string $cnpj,
        /** Your store id on the platform (`idCadIntTran`). */
        public string $storeId,
        public string $createdAt,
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
            self::wireStr($data, 'name') ?? '',
            self::wireStr($data, 'cnpj') ?? '',
            self::wireStr($data, 'storeId') ?? '',
            self::wireStr($data, 'createdAt') ?? '',
        );
    }
}
