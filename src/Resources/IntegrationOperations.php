<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Operations (sales) received through a connection.
 */
final class IntegrationOperations
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/integrations/operations — sales of every connection that wait for you to complete them.
     *
     * @param string|null $environment `test` or `live`.
     *
     * @return Result<mixed> list of `IntegrationOperation` (no pagination).
     */
    public function listPending(?string $environment = null, ?int $limit = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'GET',
            '/integrations/operations',
            query: ['environment' => $environment, 'limit' => $limit],
            workspaceId: $workspaceId,
        );
    }

    /**
     * GET /v1/integrations/operations/{id} — one sale, with the service its invoice would describe.
     *
     * @return Result<mixed> `IntegrationOperationDetail`.
     */
    public function get(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', self::path($id), workspaceId: $workspaceId);
    }

    /**
     * POST /v1/integrations/operations/{id}/ignore — mark a sale as one that needs no invoice.
     *
     * @param string $reason up to 200 characters.
     *
     * @return Result<mixed> `IntegrationOperation`.
     */
    public function ignore(string $id, string $reason, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', self::path($id) . '/ignore', json: ['reason' => $reason], workspaceId: $workspaceId);
    }

    /**
     * POST /v1/integrations/operations/{id}/resolve — complete the customer and/or the service of a sale and issue its invoice.
     *
     * @param array{customer?: array<string, mixed>, service?: array{code?: string, description?: string}, sendEmail?: bool} $params
     *
     * @return Result<mixed> `{operation, outcome}`; `outcome` is an `IntegrationOperationRetry`.
     */
    public function resolve(string $id, array $params = [], ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', self::path($id) . '/resolve', json: $params, workspaceId: $workspaceId);
    }

    /**
     * PATCH /v1/integrations/operations/{id}/customer — fill in the customer of an operation waiting for it.
     *
     * @param array{taxId: string, name?: string, email?: string} $params
     *
     * @return Result<mixed> `IntegrationOperation`.
     */
    public function completeCustomer(string $id, array $params, ?string $workspaceId = null): Result
    {
        return $this->http->request('PATCH', self::path($id) . '/customer', json: $params, workspaceId: $workspaceId);
    }

    /**
     * POST /v1/integrations/operations/{id}/retry — try to issue the invoice again.
     *
     * @return Result<mixed> `IntegrationOperationRetry`: `{state, operationId, lastError}`.
     */
    public function retry(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', self::path($id) . '/retry', workspaceId: $workspaceId);
    }

    private static function path(string $id): string
    {
        return '/integrations/operations/' . rawurlencode($id);
    }
}
