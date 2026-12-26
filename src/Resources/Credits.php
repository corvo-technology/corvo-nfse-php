<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Credits: balance, purchasable plans and the transaction history.
 */
final class Credits
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/credits — current balance.
     *
     * @return Result<mixed> `CreditBalance`: `balance` (plan notes left plus loose notes),
     *         `planRemaining`, `avulsoBalance` and `hardLimit`.
     */
    public function balance(?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/credits', workspaceId: $workspaceId);
    }

    /**
     * GET /v1/credits/plans — cursor-paginated.
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function plans(?int $limit = null, ?string $cursor = null, ?string $workspaceId = null): Result
    {
        return $this->http->list('/credits/plans', ['limit' => $limit, 'cursor' => $cursor], self::plain(), workspaceId: $workspaceId);
    }

    /**
     * GET /v1/credits/history — cursor-paginated.
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function history(?int $limit = null, ?string $cursor = null, ?string $workspaceId = null): Result
    {
        return $this->http->list('/credits/history', ['limit' => $limit, 'cursor' => $cursor], self::plain(), workspaceId: $workspaceId);
    }

    /**
     * Walk every page of GET /v1/credits/history.
     *
     * @param array{limit?: int, cursor?: string} $params
     *
     * @throws \CorvoNfse\CorvoApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterateHistory(array $params = [], ?string $workspaceId = null): \Generator
    {
        return $this->http->iterate('/credits/history', $params, self::plain(), workspaceId: $workspaceId);
    }

    /**
     * GET /v1/credits/purchase/preview?units=N — price a one-off purchase (R$ 0,99 each, at
     * least 3 notes, whole numbers). Buying is done in the dashboard.
     *
     * @return Result<mixed> `PurchasePreview`: `{units, unitPriceCents, totalCents}`.
     */
    public function previewPurchase(int $units, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/credits/purchase/preview', query: ['units' => $units], workspaceId: $workspaceId);
    }

    /** @return \Closure(mixed): mixed */
    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
