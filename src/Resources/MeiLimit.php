<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Yearly revenue limit of a MEI company.
 */
final class MeiLimit
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/companies/{id}/mei-limit
     *
     * @param int|null $year calendar year (America/Sao_Paulo); the current one by default.
     *
     * @return Result<mixed> `MeiLimit`; only `applicable` and `year` when the company is not a MEI.
     */
    public function get(string $companyId, ?int $year = null, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', self::path($companyId), query: ['year' => $year], workspaceId: $workspaceId);
    }

    /**
     * PUT /v1/companies/{id}/mei-limit/manual-revenue — what was billed outside Corvo in a year.
     *
     * @param float $amount reais; 0 clears it.
     *
     * @return Result<mixed> `MeiLimit`.
     */
    public function setManualRevenue(string $companyId, int $year, float $amount, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'PUT',
            self::path($companyId) . '/manual-revenue',
            json: ['year' => $year, 'amount' => $amount],
            workspaceId: $workspaceId,
        );
    }

    private static function path(string $companyId): string
    {
        return '/companies/' . rawurlencode($companyId) . '/mei-limit';
    }
}
