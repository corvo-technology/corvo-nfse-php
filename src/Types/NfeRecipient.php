<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Recipient of a NF-e (`type: "nfe"`). A NFC-e takes an optional `{taxId, name, email}` instead.
 */
final readonly class NfeRecipient
{
    public function __construct(
        /** CPF or CNPJ. */
        public string $taxId,
        public string $name,
        /** `indIEDest`: 1 contributor, 2 exempt, 9 non-contributor. */
        public int $indIeDest,
        public NfeAddress $address,
        public ?string $email = null,
        public ?string $stateRegistration = null,
    ) {
    }

    /** @return array<string, mixed> the wire body (camelCase), without the empty fields. */
    public function toArray(): array
    {
        return array_filter([
            'taxId' => $this->taxId,
            'name' => $this->name,
            'indIeDest' => $this->indIeDest,
            'stateRegistration' => $this->stateRegistration,
            'email' => $this->email,
            'address' => $this->address->toArray(),
        ], static fn (mixed $value): bool => $value !== null);
    }
}
