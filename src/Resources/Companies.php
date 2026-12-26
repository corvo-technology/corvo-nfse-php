<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Companies (Prestadores): create, read, update, soft-delete and paginate.
 */
final class Companies
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * POST /v1/companies
     *
     * @param array<string, mixed> $params `CompanyCreateParams` (wire camelCase). Optional `openingDate`
     *        (`YYYY-MM-DD`, sizes the MEI limit of the first year) and `dpsSeries` (1 to 99999).
     *
     * @return Result<mixed>
     */
    public function create(array $params, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', '/companies', json: $params, workspaceId: $workspaceId);
    }

    /**
     * GET /v1/companies
     *
     * @param string|null $proxyStatus office mode: `ok`, `problem` or `unknown`.
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function list(?int $limit = null, ?string $cursor = null, ?string $proxyStatus = null, ?string $workspaceId = null): Result
    {
        return $this->http->list(
            '/companies',
            ['limit' => $limit, 'cursor' => $cursor, 'proxyStatus' => $proxyStatus],
            self::plain(),
            workspaceId: $workspaceId,
        );
    }

    /**
     * Walk every page of GET /v1/companies.
     *
     * @param array{limit?: int, cursor?: string, proxyStatus?: string} $params
     *
     * @throws \CorvoNfse\CorvoApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = [], ?string $workspaceId = null): \Generator
    {
        return $this->http->iterate('/companies', $params, self::plain(), workspaceId: $workspaceId);
    }

    /**
     * POST /v1/companies/batch — office mode: register up to 100 companies from their CNPJ, one answer per row.
     * Errors `ERROR_PROXY_MODE_DISABLED` and `ERROR_BATCH_TOO_LARGE`.
     *
     * @param list<array{cnpj: string, regime?: string, aliquota?: string}> $items `regime` comes from the CNPJ
     *        registry when omitted; `aliquota` (effective DAS rate, %) is required for Simples Nacional.
     * @param string|null $certificateId office certificate every company of the call will issue with.
     *
     * @return Result<mixed> `CompanyBatchResult`: `{results, created, exists, errors}`; each result is
     *         `{cnpj, status: created|exists|error, companyId?, code?, message?}`.
     */
    public function createBatch(array $items, ?string $certificateId = null, ?string $workspaceId = null): Result
    {
        $body = ['items' => array_values($items)];
        if ($certificateId !== null) {
            $body['certificateId'] = $certificateId;
        }

        return $this->http->request('POST', '/companies/batch', json: $body, workspaceId: $workspaceId);
    }

    /**
     * GET /v1/companies/{id}
     *
     * @return Result<mixed>
     */
    public function get(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/companies/' . rawurlencode($id), workspaceId: $workspaceId);
    }

    /**
     * PATCH /v1/companies/{id}
     *
     * @param array<string, mixed> $params `CompanyUpdateParams` (wire camelCase). `certificateId` picks the
     *        certificate the company issues with (also needs the permission to view certificates); `null`
     *        detaches an office certificate. `openingDate` is `YYYY-MM-DD`, `null` removes it.
     *
     * @return Result<mixed>
     */
    public function update(string $id, array $params, ?string $workspaceId = null): Result
    {
        return $this->http->request('PATCH', '/companies/' . rawurlencode($id), json: $params, workspaceId: $workspaceId);
    }

    /**
     * DELETE /v1/companies/{id} — 204 yields `new Result(null, null)`.
     *
     * @return Result<mixed>
     */
    public function remove(string $id, ?string $workspaceId = null): Result
    {
        return $this->http->request('DELETE', '/companies/' . rawurlencode($id), workspaceId: $workspaceId);
    }

    /**
     * GET /v1/companies/{id}/nfe-settings — what the company needs to issue NF-e and NFC-e, and what it still lacks.
     *
     * @param string|null $check `sefaz` asks the SEFAZ "Consulta Cadastro" now and fills `readiness`;
     *        without it `readiness` is the last answer kept (or null).
     *
     * @return Result<mixed> `NfeSettings`; read it with {@see \CorvoNfse\Types\NfeSettings::fromArray()}.
     */
    public function getNfeSettings(string $id, ?string $check = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'GET',
            '/companies/' . rawurlencode($id) . '/nfe-settings',
            query: ['check' => $check],
            workspaceId: $workspaceId,
        );
    }

    /**
     * PUT /v1/companies/{id}/nfe-settings — set the series and the Simples tax defaults of the NF-e/NFC-e.
     *
     * @param array{
     *     crt?: int,
     *     defaultSeries?: int,
     *     nfceDefaultSeries?: int,
     *     defaultNatOp?: string,
     *     defaultCsosn?: string,
     *     pCredSN?: float|null,
     *     defaultOrigin?: int,
     *     defaultPisCst?: string,
     *     defaultCofinsCst?: string,
     *     stateRegistration?: string|null
     * } $params `defaultCsosn` is `102`, `101` (needs `pCredSN`), `400` or `500`.
     *
     * @return Result<mixed> `NfeSettings`; `registrationWarning` is set when the SEFAZ will refuse the IE just saved.
     */
    public function updateNfeSettings(string $id, array $params, ?string $workspaceId = null): Result
    {
        return $this->http->request('PUT', '/companies/' . rawurlencode($id) . '/nfe-settings', json: $params, workspaceId: $workspaceId);
    }

    /** @return \Closure(mixed): mixed */
    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
