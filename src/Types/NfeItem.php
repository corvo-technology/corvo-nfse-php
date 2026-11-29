<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * One item of a NF-e or NFC-e (`items[]` of `invoices->create()`, `calculate()` and `validate()`).
 *
 * Left out, `csosn`/`pCredSN` follow the NF-e settings of the company (Simples defaults). Corvo does not
 * calculate taxes: you inform CFOP, NCM and CSOSN. Money is a number in BRL.
 */
final readonly class NfeItem
{
    public function __construct(
        public string $code,
        public string $description,
        /** 8 digits. */
        public string $ncm,
        /** 4 digits. */
        public string $cfop,
        public string $unit,
        public float $quantity,
        public float $unitPrice,
        public ?string $csosn = null,
        /** Credit rate of the Simples Nacional (percent); required with CSOSN 101. */
        public ?float $pCredSN = null,
        public ?float $discount = null,
        public ?float $freight = null,
        public ?float $insurance = null,
        public ?float $other = null,
        public ?string $gtin = null,
        public ?string $cest = null,
    ) {
    }

    /** @return array<string, mixed> the wire body (camelCase), without the empty fields. */
    public function toArray(): array
    {
        $tax = array_filter(['csosn' => $this->csosn, 'pCredSN' => $this->pCredSN], static fn (mixed $v): bool => $v !== null);

        return array_filter([
            'code' => $this->code,
            'description' => $this->description,
            'ncm' => $this->ncm,
            'cfop' => $this->cfop,
            'unit' => $this->unit,
            'quantity' => $this->quantity,
            'unitPrice' => $this->unitPrice,
            'gtin' => $this->gtin,
            'cest' => $this->cest,
            'discount' => $this->discount,
            'freight' => $this->freight,
            'insurance' => $this->insurance,
            'other' => $this->other,
            'tax' => $tax !== [] ? $tax : null,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
