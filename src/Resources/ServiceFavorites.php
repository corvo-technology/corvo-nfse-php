<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Favorite services of a company (one-click description, code and amount).
 */
final class ServiceFavorites
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/companies/{companyId}/service-favorites — `data` is a plain list (no pagination).
     *
     * @param string|null $kind `service` (default) or `product` (the items of a NF-e/NFC-e).
     *
     * @return Result<mixed> list of `ServiceFavorite`.
     */
    public function list(string $companyId, ?string $kind = null): Result
    {
        return $this->http->request('GET', self::path($companyId), query: ['kind' => $kind]);
    }

    /**
     * POST /v1/companies/{companyId}/service-favorites
     *
     * @param array<string, mixed> $params a service: `{label, description, serviceCode, municipalityCode?, amountCents?}`;
     *        a product: `{kind: "product", description, ncm, unitPrice, code?, gtin?, cest?, cfop?, unit?, csosn?, origin?}`
     *        (saving the same `description` again updates it; up to 500 per company).
     *
     * @return Result<mixed> `ServiceFavorite`.
     */
    public function create(string $companyId, array $params): Result
    {
        return $this->http->request('POST', self::path($companyId), json: $params);
    }

    /**
     * DELETE /v1/companies/{companyId}/service-favorites/{favoriteId} — returns `{deleted: true}`.
     *
     * @return Result<mixed>
     */
    public function remove(string $companyId, string $favoriteId): Result
    {
        return $this->http->request('DELETE', self::path($companyId) . '/' . rawurlencode($favoriteId));
    }

    private static function path(string $companyId): string
    {
        return '/companies/' . rawurlencode($companyId) . '/service-favorites';
    }
}
