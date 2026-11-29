<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Address of the recipient of a NF-e (all fields but `complement` are required).
 */
final readonly class NfeAddress
{
    public function __construct(
        public string $street,
        public string $number,
        public string $district,
        public string $zip,
        /** IBGE code of the city (7 digits). */
        public string $cityCode,
        public string $city,
        public string $state,
        public ?string $complement = null,
    ) {
    }

    /** @return array<string, string> the wire body (camelCase), without the empty fields. */
    public function toArray(): array
    {
        return array_filter([
            'street' => $this->street,
            'number' => $this->number,
            'complement' => $this->complement,
            'district' => $this->district,
            'zip' => $this->zip,
            'cityCode' => $this->cityCode,
            'city' => $this->city,
            'state' => $this->state,
        ], static fn (?string $value): bool => $value !== null);
    }
}
