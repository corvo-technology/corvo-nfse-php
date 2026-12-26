<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;
use InvalidArgumentException;

/**
 * Invoices: issue, read, list, download documents and send emails, for the NFS-e, the NF-e (model 55)
 * and the NFC-e (model 65).
 *
 * Send `type: "nfe"` or `type: "nfce"` in the body to work with goods; without `type` the call is an NFS-e.
 * Resources come straight in the response `data`; lists add `pagination`. Read an invoice by `type`
 * with {@see \CorvoNfse\Types\InvoiceDocument::fromArray()}.
 */
final class Invoices
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * POST /v1/invoices
     *
     * @param array<string, mixed> $params `InvoiceCreateParams` (wire camelCase). Identify the
     *        company with `companyId` or `companyTaxId`; `customer` is optional (when sent,
     *        `taxId` is required); `service.code`, `service.municipalityCode` and
     *        `service.description` are optional; `options.type` is `IMMEDIATE` (default), `SCHEDULE`
     *        or `RECURRING` (then `options.recurrence: {frequency: WEEKLY|BIWEEKLY|MONTHLY, endsOn?}`
     *        is required). `purchaseOrder` (up to 60 characters) and `notes` (up to 2000) are optional;
     *        `customer.foreign` describes a customer outside Brazil, and then `service.foreignTrade`
     *        (`ForeignTrade`: `serviceMode`, `relationship`, `currency`, `amountInCurrency`, ...) is required.
     *        `customer.address` takes `cityCode`, `district` and `number` (required when the ISS is withheld).
     *        A NF-e sold through a marketplace takes `intermediary` ({@see \CorvoNfse\Types\NfeIntermediary})
     *        and `indPres` (1, 2, 3, 4, 5 or 9; defaults to 2 with an intermediary, else 1).
     *        `discount` is the unconditional discount in BRL (0 up to `amount`); `deduction` is the
     *        ISS base deduction declared by the issuer (greater than 0 and less than `amount` minus
     *        `discount`; the invoice is still issued for the full `amount`).
     *        For a NF-e or NFC-e send `type: "nfe"` or `"nfce"` with `companyId`, `items` and
     *        `payments` (and `recipient` for the NF-e): see {@see \CorvoNfse\Types\NfeItem} and
     *        its siblings, whose `toArray()` builds these parts. The NF-e/NFC-e answer is `NfeAccepted`
     *        (`{type, id, status}`); a NFC-e issued off-line answers `NfceOfflineAccepted`.
     * @param string|null $idempotencyKey safe retry key; sent as `Idempotency-Key`.
     *
     * @return Result<mixed> an `Invoice` (queued) for `IMMEDIATE`; for `SCHEDULE` and `RECURRING`
     *         the `Schedule` that was created (snake_case fields, `kind` and `anchor_on`; see
     *         {@see \CorvoNfse\Types\Schedule::isSchedule()}). Follow its runs with `schedules->listRuns()`.
     */
    public function create(array $params, ?string $idempotencyKey = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices',
            json: $params,
            idempotencyKey: $idempotencyKey,
            workspaceId: $workspaceId,
        );
    }

    /**
     * POST /v1/invoices/batches — issue 1 to 50 invoices in one call, for one company or several.
     *
     * Items are checked one by one: valid ones are saved together, invalid ones come back
     * `rejected` and are not saved. Match `results[].index` to the item you sent, fix only the
     * rejected ones and send them again. Send an `idempotencyKey` per item: the `Idempotency-Key`
     * header is not used by this route.
     *
     * @param list<array<string, mixed>> $invoices items with the fields of {@see create()} plus an
     *        optional `idempotencyKey` (up to 255 characters).
     *
     * @return Result<mixed> array{total: int, accepted: int, rejected: int, results: list<array{
     *         index: int, status: string, replayed?: true, invoice?: array<string, mixed>,
     *         error?: array{code: string, message: string, details?: mixed}}>}
     */
    public function createBatch(array $invoices, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', '/invoices/batches', json: ['invoices' => $invoices], workspaceId: $workspaceId);
    }

    /**
     * POST /v1/invoices/calculate — estimate the taxes without issuing, storing or charging.
     *
     * Same body as {@see create()} for an NFS-e. For goods send `{type: "nfe"|"nfce", companyId, items,
     * recipient?}` (each item with `ncm`, `cfop`, `quantity`, `unitPrice`; optional `csosn`/`pCredSN`,
     * `discount`, `freight`, `insurance`, `other`); the answer carries `warnings` as `{code, message, step}`.
     * The answer is an NFS-e calculation, or for `nfe`/`nfce` a `ProductCalculation`
     * (`items`, `totals`, `warnings`); it is returned as is, never forced into the NFS-e shape. A fiscal gap is not an error: the result has
     * `status: "blocked"` with `blocking` and `pendingFields`. Money values are decimal strings.
     *
     * @param array<string, mixed> $params `InvoiceCreateParams` (wire camelCase).
     *
     * @return Result<mixed>
     */
    public function calculate(array $params, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', '/invoices/calculate', json: $params, workspaceId: $workspaceId);
    }

    /**
     * GET /v1/invoices/{id} — an `Invoice` (NFS-e) or a `Nfe` (NF-e/NFC-e), told apart by `type`.
     *
     * @return Result<mixed>
     */
    public function get(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/invoices/' . rawurlencode($id), workspaceId: $workspaceId);
    }

    /**
     * GET /v1/invoices/external/{externalId} — one invoice by your own reference, of any type.
     *
     * The match is exact. `404` when none has it; `409` `EXTERNAL_ID_AMBIGUOUS` when more than one does
     * (narrow it down with {@see list()} and `companyId`);
     * the error `details` is the list of matches, each `{id, type, status, createdAt}`.
     *
     * @return Result<mixed> an `Invoice` or a `Nfe`, by `type`.
     */
    public function getByExternalId(string $externalId, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/invoices/external/' . rawurlencode($externalId), workspaceId: $workspaceId);
    }

    /**
     * GET /v1/invoices — cursor-paginated.
     *
     * `type` is `nfse` (default), `nfe`, `nfce` or `all`; `origin` is `dashboard`, `api`, `integration`,
     * `schedule` or `import`. `externalId` filters every type. With `type` `all`, `origin` takes
     * `integration`, `schedule` or `import` (`dashboard` and `api` are NFS-e only), and each item also
     * has `customerName`, `description`, `itemCount`, `scheduledFor`, `portalFlag`, `errorCode` and
     * `errorMessage`. `customerTaxId` also takes an alphanumeric CNPJ.
     *
     * @param array{
     *     type?: string,
     *     origin?: string,
     *     companyId?: string,
     *     status?: string,
     *     from?: string,
     *     to?: string,
     *     externalId?: string,
     *     customerTaxId?: string,
     *     limit?: int,
     *     cursor?: string
     * } $params
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function list(array $params = [], ?string $workspaceId = null): Result
    {
        return $this->http->list('/invoices', $params, self::plain(), workspaceId: $workspaceId);
    }

    /**
     * Walk every page of GET /v1/invoices.
     *
     * @param array<string, mixed> $params same shape as {@see list()}.
     *
     * @throws \CorvoNfse\CorvoApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = [], ?string $workspaceId = null): \Generator
    {
        return $this->http->iterate('/invoices', $params, self::plain(), workspaceId: $workspaceId);
    }

    /**
     * GET /v1/invoices/{id}/events — status transitions, cursor-paginated.
     *
     * @param array{limit?: int, cursor?: string} $params
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function events(string $id, array $params = [], ?string $workspaceId = null): Result
    {
        return $this->http->list(
            '/invoices/' . rawurlencode($id) . '/events',
            $params,
            self::plain(),
            workspaceId: $workspaceId,
        );
    }

    /**
     * GET /v1/invoices/{id}/pdf — raw bytes in `Result->data` as a DownloadedFile.
     *
     * @param string|null $layout NFC-e cupom paper: `80mm` (default) or `a4`.
     *
     * @return Result<mixed>
     */
    public function pdf(string $id, ?string $layout = null, ?string $workspaceId = null): Result
    {
        return $this->http->requestRaw(
            'GET',
            '/invoices/' . rawurlencode($id) . '/pdf',
            $layout !== null ? ['layout' => $layout] : null,
            workspaceId: $workspaceId,
        );
    }

    /**
     * GET /v1/invoices/{id}/xml — raw bytes in `Result->data` as a DownloadedFile.
     *
     * @return Result<mixed>
     */
    public function xml(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->requestRaw('GET', '/invoices/' . rawurlencode($id) . '/xml', workspaceId: $workspaceId);
    }

    /**
     * POST /v1/invoices/{id}/download-url — a short-lived signed URL.
     *
     * @return Result<mixed>
     */
    public function downloadUrl(string $id, string $format, ?string $workspaceId = null): Result
    {
        if ($format !== 'pdf' && $format !== 'xml') {
            throw new InvalidArgumentException('Corvo: format must be "pdf" or "xml", got: ' . $format);
        }

        return $this->http->request(
            'POST',
            '/invoices/' . rawurlencode($id) . '/download-url',
            json: ['format' => $format],
            workspaceId: $workspaceId,
        );
    }

    /**
     * POST /v1/invoices/{id}/email — (re)send the invoice email.
     *
     * @param string|null $idempotencyKey safe retry key; sent as `Idempotency-Key`.
     * @param string|null $email send to this address instead of the customer's.
     *
     * @return Result<mixed> `InvoiceEmailRequest`: `{emailId, status}`.
     */
    public function sendEmail(string $id, ?string $idempotencyKey = null, ?string $email = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices/' . rawurlencode($id) . '/email',
            json: $email !== null ? ['email' => $email] : null,
            idempotencyKey: $idempotencyKey,
            workspaceId: $workspaceId,
        );
    }

    /**
     * POST /v1/invoices/{id}/substitute — replace an authorized invoice with a corrected one (answers 202
     * with the new invoice, `substitutesInvoiceId` set). Only `description` (why), `service.description`,
     * `purchaseOrder` and `notes` can change. Error `ERROR_INVOICE_NOT_SUBSTITUTABLE`.
     *
     * @param array{description: string, service?: array{description?: string}, purchaseOrder?: string, notes?: string} $params
     * @param string|null $idempotencyKey safe retry key; sent as `Idempotency-Key`.
     *
     * @return Result<mixed> `Invoice`.
     */
    public function substitute(string $id, array $params, ?string $idempotencyKey = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices/' . rawurlencode($id) . '/substitute',
            json: $params,
            idempotencyKey: $idempotencyKey,
            workspaceId: $workspaceId,
        );
    }

    /**
     * GET /v1/invoices/overview — counters, daily activity and the latest invoices.
     *
     * @param string|null $period `7d` (default) or `30d`.
     *
     * @return Result<mixed> `InvoiceOverview`.
     */
    public function overview(?string $period = null, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/invoices/overview', query: ['period' => $period], workspaceId: $workspaceId);
    }

    /**
     * POST /v1/invoices/review — resolve invoices in `manual_review` (up to 100): retry or discard.
     *
     * @param string $action `retry` or `discard`.
     * @param list<string> $invoiceIds
     *
     * @return Result<mixed> `{results: list<{id, outcome: accepted|skipped, reason?}>}`.
     */
    public function review(string $action, array $invoiceIds, ?string $workspaceId = null): Result
    {
        if ($action !== 'retry' && $action !== 'discard') {
            throw new InvalidArgumentException('Corvo: action must be "retry" or "discard", got: ' . $action);
        }

        return $this->http->request(
            'POST',
            '/invoices/review',
            json: ['action' => $action, 'invoiceIds' => array_values($invoiceIds)],
            workspaceId: $workspaceId,
        );
    }

    /**
     * POST /v1/invoices/{id}/cancel
     *
     * A queued invoice is cancelled at once (`status: "cancelled"`); an authorized one moves to
     * `cancelling` while the cancellation is processed, and a processing one stays `processing`
     * with `cancellationRequestedAt` set. Call {@see get()} later: `cancelled` when done, or back
     * to `authorized` with `lastErrorCode` when the cancellation was rejected.
     *
     * @param string $reason `issue_error`, `service_not_provided` or `other`.
     * @param string|null $description 15 to 255 characters; required for an authorized or
     *        processing invoice, optional for a queued one.
     *
     * @return Result<mixed>
     */
    public function cancel(string $id, string $reason, ?string $description = null, ?string $workspaceId = null): Result
    {
        $body = ['reason' => $reason];
        if ($description !== null) {
            $body['description'] = $description;
        }

        return $this->http->request('POST', '/invoices/' . rawurlencode($id) . '/cancel', json: $body, workspaceId: $workspaceId);
    }

    /**
     * POST /v1/invoices/validate — dry-run of a NF-e or NFC-e: same checks as the real issue, builds the
     * note and checks it against the official layout, but sends nothing, reserves no number and charges nothing.
     *
     * @param array<string, mixed> $params the body of {@see create()} with `type` `nfe` or `nfce`.
     * @param bool $includeXml also return the preview XML (placeholder signature).
     *
     * @return Result<mixed> `NfeValidation`: `{valid, accessKeyPreview, xml?}`.
     */
    public function validate(array $params, bool $includeXml = false, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices/validate',
            query: $includeXml ? ['includeXml' => 'true'] : null,
            json: $params,
            workspaceId: $workspaceId,
        );
    }

    /**
     * POST /v1/invoices/{id}/cancel for a NF-e or NFC-e — the body takes `justification`, not `reason`.
     *
     * Answers `202` with `cancelling`; the note becomes `cancelled` when the SEFAZ registers the event
     * (webhook `nfe.document.cancelled` or `nfce.document.cancelled`). A NFC-e should be cancelled
     * within 30 minutes of the authorization.
     *
     * @param string $justification 15 to 255 characters, printable Latin-1.
     *
     * @return Result<mixed> a `Nfe`.
     */
    public function cancelNfe(string $id, string $justification, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices/' . rawurlencode($id) . '/cancel',
            json: ['justification' => $justification],
            workspaceId: $workspaceId,
        );
    }

    /**
     * POST /v1/invoices/{id}/corrections — a correction letter (CC-e), NF-e only (the NFC-e has none:
     * `422` `INVOICE_OPERATION_NOT_SUPPORTED`).
     *
     * @param string $correction 15 to 1000 characters; up to 20 letters per note. It fixes text only.
     *
     * @return Result<mixed> `NfeEvent`.
     */
    public function correct(string $id, string $correction, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices/' . rawurlencode($id) . '/corrections',
            json: ['correction' => $correction],
            workspaceId: $workspaceId,
        );
    }

    /**
     * PUT /v1/invoices/{id} — correct and send a rejected NF-e or NFC-e again (it keeps its number).
     *
     * @param array<string, mixed> $params the same body as {@see create()} for that type.
     *
     * @return Result<mixed> `NfeAccepted`.
     */
    public function resubmit(string $id, array $params, ?string $workspaceId = null): Result
    {
        return $this->http->request('PUT', '/invoices/' . rawurlencode($id), json: $params, workspaceId: $workspaceId);
    }

    /**
     * POST /v1/invoices/{id}/discard — give up a rejected NF-e or NFC-e (its number then needs an inutilization).
     *
     * @return Result<mixed> a `Nfe` with `status: "discarded"`.
     */
    public function discard(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', '/invoices/' . rawurlencode($id) . '/discard', workspaceId: $workspaceId);
    }

    /**
     * POST /v1/invoices/{id}/sync — ask the SEFAZ about the NF-e or NFC-e by its key.
     *
     * @return Result<mixed> a `Nfe`.
     */
    public function sync(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', '/invoices/' . rawurlencode($id) . '/sync', workspaceId: $workspaceId);
    }

    /**
     * GET /v1/invoices/number-gaps — skipped NF-e or NFC-e numbers per company and series.
     *
     * @param string $type `nfe` or `nfce`.
     *
     * @return Result<mixed> list of `NfeNumberGap`: `{companyId, series, start, end}`.
     */
    public function numberGaps(string $type, ?string $companyId = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'GET',
            '/invoices/number-gaps',
            query: ['type' => self::nfeType($type), 'companyId' => $companyId],
            workspaceId: $workspaceId,
        );
    }

    /**
     * POST /v1/invoices/inutilizations — void a range of NF-e or NFC-e numbers at the SEFAZ. It cannot be undone.
     *
     * @param array{type: string, companyId: string, series: int, start: int, end: int, justification: string} $params
     *        `type` is `nfe` or `nfce`; the justification has 15 to 255 characters; one request voids up to 1000 numbers.
     * @param string|null $idempotencyKey safe retry key; sent as `Idempotency-Key`.
     *
     * @return Result<mixed> `NfeInutilization` (`pending`, then `homologada` or `rejected`).
     */
    public function createInutilization(array $params, ?string $idempotencyKey = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            '/invoices/inutilizations',
            json: $params,
            idempotencyKey: $idempotencyKey,
            workspaceId: $workspaceId,
        );
    }

    /**
     * GET /v1/invoices/inutilizations — cursor-paginated.
     *
     * @param array{type: string, companyId?: string, status?: string, limit?: int, cursor?: string} $params
     *        `type` is required (`nfe` or `nfce`); `status` is `pending`, `homologada` or `rejected`.
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function listInutilizations(array $params, ?string $workspaceId = null): Result
    {
        return $this->http->list('/invoices/inutilizations', $params, self::plain(), workspaceId: $workspaceId);
    }

    private static function nfeType(string $type): string
    {
        if ($type !== 'nfe' && $type !== 'nfce') {
            throw new InvalidArgumentException('Corvo: type must be "nfe" or "nfce", got: ' . $type);
        }

        return $type;
    }

    /** @return \Closure(mixed): mixed */
    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
