<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * One payment of a NF-e or NFC-e (`payments[]`).
 */
final readonly class NfePayment
{
    /**
     * @param array<string, mixed>|null $card
     */
    public function __construct(
        /** Payment means (`tPag`), 2 digits: `01` cash, `03` credit card, `04` debit card, `17` PIX, ... */
        public string $tPag,
        public float $amount,
        /** NFC-e only: `{tpIntegra, tBand?, cAut?, cnpj?}`; the SEFAZ requires it with `tPag` 03, 04 and 17. */
        public ?array $card = null,
    ) {
    }

    /** @return array<string, mixed> the wire body (camelCase), without the empty fields. */
    public function toArray(): array
    {
        return array_filter([
            'tPag' => $this->tPag,
            'amount' => $this->amount,
            'card' => $this->card,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
