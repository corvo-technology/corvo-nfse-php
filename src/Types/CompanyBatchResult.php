<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the answer of `companies->createBatch()`.
 */
final readonly class CompanyBatchResult
{
    use Wire;

    public function __construct(
        /** @var array<mixed> one `{cnpj, status, companyId?, code?, message?}` per sent row, in order. */
        public array $results,
        public int $created,
        public int $exists,
        public int $errors,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireArr($data, 'results'),
            self::wireInt($data, 'created') ?? 0,
            self::wireInt($data, 'exists') ?? 0,
            self::wireInt($data, 'errors') ?? 0,
        );
    }
}
