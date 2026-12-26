<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the `Invoice` entity.
 *
 * Snapshot fields (`emailSnapshot`, `customerSnapshot`, `serviceSnapshot`,
 * `taxSnapshot`) are passed through as raw arrays, exactly as the server
 * speaks them.
 */
final readonly class Invoice
{
    use Wire;

    /**
     * @param array<mixed> $emailSnapshot
     * @param array<mixed> $customerSnapshot
     * @param array<mixed> $serviceSnapshot
     * @param array<mixed> $taxSnapshot
     */
    public function __construct(
        public string $id,
        public string $companyId,
        public string $tenantId,
        public string $environment,
        public int $documentKeyVersion,
        /** @var array<mixed> */
        public array $emailSnapshot,
        public ?string $externalId,
        public ?string $idempotencyKey,
        public string $status,
        /** @var array<mixed> */
        public array $customerSnapshot,
        /** @var array<mixed> */
        public array $serviceSnapshot,
        /** @var array<mixed> */
        public array $taxSnapshot,
        public float $amount,
        public string $currency,
        public string $competenceDate,
        public ?string $dpsId,
        public ?string $dpsSeries,
        public ?int $dpsNumber,
        public ?string $accessKey,
        public ?int $nfseNumber,
        public ?string $fiscalProvider,
        public ?string $fiscalSchemaVersion,
        public ?string $issuedAt,
        public ?string $authorizedAt,
        public ?string $lastErrorCode,
        public ?string $lastErrorMessage,
        public ?string $lastErrorProvider,
        public ?string $documentsReadyAt,
        public ?string $lastEmailStatus,
        public ?string $lastEmailSentAt,
        public string $createdAt,
        public string $updatedAt,
        public string $documentsStatus,
        public ?string $emailStatus,
        public string $stage,
        /** When a scheduled invoice is released (ISO), or null for an immediate one. */
        public ?string $scheduledFor,
        /** Unconditional discount in BRL, when one was declared. */
        public ?float $discount = null,
        /** Deduction from the ISS base in BRL, when one was declared. */
        public ?float $deduction = null,
        /** `issue_error`, `service_not_provided` or `other`; null until a cancellation is requested. */
        public ?string $cancellationReason = null,
        public ?string $cancellationDescription = null,
        /** When the invoice reached `cancelled` (ISO), or null. */
        public ?string $cancelledAt = null,
        /** When a cancellation was requested (ISO), or null. */
        public ?string $cancellationRequestedAt = null,
        /** On a substitute: the id of the invoice it replaces. */
        public ?string $substitutesInvoiceId = null,
        public ?string $substitutionDescription = null,
        /** `taker_rejected` or `blocked`, from the national portal; null otherwise. */
        public ?string $portalFlag = null,
        /** @var array<mixed>|null `{id}` of the certificate that signed; null when none yet. */
        public ?array $certificate = null,
        /** @var array<mixed>|null `{type, label}`: who asked for the note. */
        public ?array $authorizedBy = null,
        /** @var array<mixed> list of `{code, message}`, only on the answer that issues a note above the MEI limit. */
        public array $warnings = [],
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
            self::wireStr($data, 'tenantId') ?? '',
            self::wireStr($data, 'environment') ?? '',
            self::wireInt($data, 'documentKeyVersion') ?? 0,
            self::wireArr($data, 'emailSnapshot'),
            self::wireStr($data, 'externalId'),
            self::wireStr($data, 'idempotencyKey'),
            self::wireStr($data, 'status') ?? '',
            self::wireArr($data, 'customerSnapshot'),
            self::wireArr($data, 'serviceSnapshot'),
            self::wireArr($data, 'taxSnapshot'),
            self::wireFloat($data, 'amount') ?? 0.0,
            self::wireStr($data, 'currency') ?? '',
            self::wireStr($data, 'competenceDate') ?? '',
            self::wireStr($data, 'dpsId'),
            self::wireStr($data, 'dpsSeries'),
            self::wireInt($data, 'dpsNumber'),
            self::wireStr($data, 'accessKey'),
            self::wireInt($data, 'nfseNumber'),
            self::wireStr($data, 'fiscalProvider'),
            self::wireStr($data, 'fiscalSchemaVersion'),
            self::wireStr($data, 'issuedAt'),
            self::wireStr($data, 'authorizedAt'),
            self::wireStr($data, 'lastErrorCode'),
            self::wireStr($data, 'lastErrorMessage'),
            self::wireStr($data, 'lastErrorProvider'),
            self::wireStr($data, 'documentsReadyAt'),
            self::wireStr($data, 'lastEmailStatus'),
            self::wireStr($data, 'lastEmailSentAt'),
            self::wireStr($data, 'createdAt') ?? '',
            self::wireStr($data, 'updatedAt') ?? '',
            self::wireStr($data, 'documentsStatus') ?? '',
            self::wireStr($data, 'emailStatus'),
            self::wireStr($data, 'stage') ?? '',
            self::wireStr($data, 'scheduledFor'),
            self::wireFloat($data, 'discount'),
            self::wireFloat($data, 'deduction'),
            self::wireStr($data, 'cancellationReason'),
            self::wireStr($data, 'cancellationDescription'),
            self::wireStr($data, 'cancelledAt'),
            self::wireStr($data, 'cancellationRequestedAt'),
            self::wireStr($data, 'substitutesInvoiceId'),
            self::wireStr($data, 'substitutionDescription'),
            self::wireStr($data, 'portalFlag'),
            is_array($data['certificate'] ?? null) ? $data['certificate'] : null,
            is_array($data['authorizedBy'] ?? null) ? $data['authorizedBy'] : null,
            self::wireArr($data, 'warnings'),
        );
    }
}
