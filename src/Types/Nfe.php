<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of a NF-e (model 55) or NFC-e (model 65), as `GET /v1/invoices/{id}` answers when `type`
 * is `nfe` or `nfce`.
 *
 * `recipient`, `items`, `totals`, `payment`, `lastError` and `fiscalEvents` are passed through as raw
 * arrays, exactly as the server speaks them. Money in `totals` and `items` is a 2-place string.
 */
final readonly class Nfe
{
    use Wire;

    /**
     * @param array<mixed>|null $recipient the recipient as it went in the XML; null on a NFC-e to an unidentified consumer.
     * @param array<mixed> $items
     * @param array<mixed> $totals `{vProd, vDesc, vFrete, vSeg, vOutro, vNF}`.
     * @param array<mixed> $payment `{payments, change}`.
     * @param array<mixed>|null $lastError `{type, code, message, hint?}`.
     * @param list<NfeEvent> $fiscalEvents cancellations and correction letters.
     */
    public function __construct(
        /** `nfe` or `nfce`. */
        public string $type,
        public string $id,
        public string $companyId,
        public string $environment,
        /** 55 for the NF-e, 65 for the NFC-e. */
        public int $model,
        /** `queued`, `contingency_pending`, `processing`, `authorized`, `rejected`, `denied`, `retry_pending`, ... `discarded`. */
        public string $status,
        public ?int $series,
        public ?int $number,
        public ?string $accessKey,
        public ?string $issuedAt,
        public ?string $authorizedAt,
        public ?string $protocol,
        public ?string $cStat,
        public ?string $xMotivo,
        public string $natOp,
        public ?array $recipient,
        public array $items,
        public array $totals,
        public array $payment,
        public ?string $additionalInfo,
        public ?string $externalId,
        public ?string $cancelReason,
        public ?string $cancelRequestedAt,
        public bool $documentsReady,
        public ?string $documentsReadyAt,
        public string $documentsStatus,
        public string $stage,
        public ?string $emailStatus,
        public ?string $emailSentAt,
        public int $attempt,
        public ?array $lastError,
        public ?string $nextCheckAt,
        public string $createdAt,
        public string $updatedAt,
        /** When it was issued in contingency (off-line NFC-e or NF-e through the SVC), or null. */
        public ?string $contingencyAt = null,
        public ?string $contingencyDeadlineAt = null,
        public ?string $contingencyReason = null,
        public ?int $emissionType = null,
        public ?string $qrCode = null,
        public ?string $urlChave = null,
        public array $fiscalEvents = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        $recipient = $data['recipient'] ?? null;
        $lastError = $data['lastError'] ?? null;
        $events = [];
        foreach (self::wireArr($data, 'fiscalEvents') as $event) {
            if (is_array($event)) {
                $events[] = NfeEvent::fromArray($event);
            }
        }

        return new self(
            self::wireStr($data, 'type') ?? 'nfe',
            self::wireStr($data, 'id') ?? '',
            self::wireStr($data, 'companyId') ?? '',
            self::wireStr($data, 'environment') ?? '',
            self::wireInt($data, 'model') ?? 55,
            self::wireStr($data, 'status') ?? '',
            self::wireInt($data, 'series'),
            self::wireInt($data, 'number'),
            self::wireStr($data, 'accessKey'),
            self::wireStr($data, 'issuedAt'),
            self::wireStr($data, 'authorizedAt'),
            self::wireStr($data, 'protocol'),
            self::wireStr($data, 'cStat'),
            self::wireStr($data, 'xMotivo'),
            self::wireStr($data, 'natOp') ?? '',
            is_array($recipient) ? $recipient : null,
            self::wireArr($data, 'items'),
            self::wireArr($data, 'totals'),
            self::wireArr($data, 'payment'),
            self::wireStr($data, 'additionalInfo'),
            self::wireStr($data, 'externalId'),
            self::wireStr($data, 'cancelReason'),
            self::wireStr($data, 'cancelRequestedAt'),
            self::wireBool($data, 'documentsReady') ?? false,
            self::wireStr($data, 'documentsReadyAt'),
            self::wireStr($data, 'documentsStatus') ?? '',
            self::wireStr($data, 'stage') ?? '',
            self::wireStr($data, 'emailStatus'),
            self::wireStr($data, 'emailSentAt'),
            self::wireInt($data, 'attempt') ?? 1,
            is_array($lastError) ? $lastError : null,
            self::wireStr($data, 'nextCheckAt'),
            self::wireStr($data, 'createdAt') ?? '',
            self::wireStr($data, 'updatedAt') ?? '',
            self::wireStr($data, 'contingencyAt'),
            self::wireStr($data, 'contingencyDeadlineAt'),
            self::wireStr($data, 'contingencyReason'),
            self::wireInt($data, 'emissionType'),
            self::wireStr($data, 'qrCode'),
            self::wireStr($data, 'urlChave'),
            $events,
        );
    }
}
