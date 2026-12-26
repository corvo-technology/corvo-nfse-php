<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Delivery log of every webhook attempt: list, iterate, stats and retry.
 */
final class Deliveries
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/webhooks/deliveries
     *
     * @param string|null $invoiceId only deliveries about this invoice.
     * @param string|null $documentId only deliveries about this NF-e.
     * @param string|null $eventType only this event, for example `nfe.document.authorized`.
     * @param string|null $status `pending`, `sent`, `delayed`, `failed` or `manual_retry`.
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function list(
        ?int $hours = null,
        ?string $environment = null,
        ?int $limit = null,
        ?string $cursor = null,
        ?string $invoiceId = null,
        ?string $documentId = null,
        ?string $eventType = null,
        ?string $status = null,
        ?string $workspaceId = null,
    ): Result {
        return $this->http->list(
            '/webhooks/deliveries',
            [
                'hours' => $hours,
                'environment' => $environment,
                'limit' => $limit,
                'cursor' => $cursor,
                'invoice_id' => $invoiceId,
                'document_id' => $documentId,
                'event_type' => $eventType,
                'status' => $status,
            ],
            self::plain(),
            workspaceId: $workspaceId,
        );
    }

    /**
     * Walk every page of GET /v1/webhooks/deliveries.
     *
     * @param array{hours?: int, environment?: string, limit?: int, cursor?: string, invoice_id?: string, document_id?: string, event_type?: string, status?: string} $params
     *
     * @throws \CorvoNfse\CorvoApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = [], ?string $workspaceId = null): \Generator
    {
        return $this->http->iterate('/webhooks/deliveries', $params, self::plain(), workspaceId: $workspaceId);
    }

    /**
     * GET /v1/webhooks/deliveries/stats — counters for the last N hours.
     *
     * @return Result<mixed>
     */
    public function stats(?int $hours = null, ?string $environment = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'GET',
            '/webhooks/deliveries/stats',
            query: ['hours' => $hours, 'environment' => $environment],
            workspaceId: $workspaceId,
        );
    }

    /**
     * POST /v1/webhooks/deliveries/{deliveryId}/retry — returns `{retried: true}`.
     *
     * @return Result<mixed>
     */
    public function retry(string $deliveryId, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            '/webhooks/deliveries/' . rawurlencode($deliveryId) . '/retry',
            workspaceId: $workspaceId,
        );
    }

    /** @return \Closure(mixed): mixed */
    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
