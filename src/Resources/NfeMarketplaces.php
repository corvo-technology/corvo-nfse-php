<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Marketplaces a company sells on, to fill the `intermediary` of a NF-e (see {@see \CorvoNfse\Types\NfeIntermediary}).
 */
final class NfeMarketplaces
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/companies/{companyId}/nfe-marketplaces — `data` is a plain list.
     *
     * @return Result<mixed> list of `NfeMarketplace`.
     */
    public function list(string $companyId, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', self::path($companyId), workspaceId: $workspaceId);
    }

    /**
     * POST /v1/companies/{companyId}/nfe-marketplaces — the same CNPJ updates the saved one; up to 30 per
     * company. Errors `ERROR_MARKETPLACE_CNPJ_INVALID` (422) and `ERROR_MARKETPLACES_LIMIT` (409).
     *
     * @param array{name: string, cnpj: string, storeId: string} $params `storeId` is your store id on the
     *        platform (NF-e `idCadIntTran`).
     *
     * @return Result<mixed> `NfeMarketplace`.
     */
    public function save(string $companyId, array $params, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', self::path($companyId), json: $params, workspaceId: $workspaceId);
    }

    /**
     * DELETE /v1/companies/{companyId}/nfe-marketplaces/{marketplaceId} — error `ERROR_MARKETPLACE_NOT_FOUND`.
     *
     * @return Result<mixed>
     */
    public function remove(string $companyId, string $marketplaceId, ?string $workspaceId = null): Result
    {
        return $this->http->request('DELETE', self::path($companyId) . '/' . rawurlencode($marketplaceId), workspaceId: $workspaceId);
    }

    private static function path(string $companyId): string
    {
        return '/companies/' . rawurlencode($companyId) . '/nfe-marketplaces';
    }
}
