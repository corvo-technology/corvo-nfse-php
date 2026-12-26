<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of a customer saved in the address book (`GET /customers`).
 */
final readonly class SavedCustomer
{
    use Wire;

    public function __construct(
        public string $createdAt,
        public ?string $email,
        public string $lastUsedAt,
        public string $name,
        public string $taxId,
        public string $updatedAt,
        /** Use it in `customers->get/update/remove` for a customer abroad. */
        public ?string $id = null,
        /**
         * Set for a customer abroad (then `taxId` is empty): `{country, postalCode, city, region, street,
         * number, district, complement?, taxId?, noTaxIdReason?}`.
         *
         * @var array<mixed>|null
         */
        public ?array $foreign = null,
        /** @var array<mixed>|null */
        public ?array $address = null,
        /** 1 contributor, 2 exempt, 9 non-contributor. */
        public ?int $indIeDest = null,
        public ?string $stateRegistration = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'createdAt') ?? '',
            self::wireStr($data, 'email'),
            self::wireStr($data, 'lastUsedAt') ?? '',
            self::wireStr($data, 'name') ?? '',
            self::wireStr($data, 'taxId') ?? '',
            self::wireStr($data, 'updatedAt') ?? '',
            self::wireStr($data, 'id'),
            is_array($data['foreign'] ?? null) ? $data['foreign'] : null,
            is_array($data['address'] ?? null) ? $data['address'] : null,
            self::wireInt($data, 'indIeDest'),
            self::wireStr($data, 'stateRegistration'),
        );
    }
}
