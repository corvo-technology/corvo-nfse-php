<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Marketplace a NF-e sale was made on (`intermediary` of the NF-e body).
 */
final readonly class NfeIntermediary
{
    public function __construct(
        /** CNPJ of the platform. */
        public string $cnpj,
        /** `idCadIntTran`: the name or id of the seller on the platform. */
        public string $id,
    ) {
    }

    /** @return array{cnpj: string, id: string} the wire body. */
    public function toArray(): array
    {
        return ['cnpj' => $this->cnpj, 'id' => $this->id];
    }
}
