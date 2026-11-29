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
     * @param array<string, mixed> $params `CompanyCreateParams` (wire camelCase).
     *
     * @return Result<mixed>
     */
    public function create(array $params): Result
    {
        return $this->http->request('POST', '/companies', json: $params);
    }

    /**
     * GET /v1/companies
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>}
     */
    public function list(?int $limit = null, ?string $cursor = null): Result
    {
        return $this->http->list('/companies', ['limit' => $limit, 'cursor' => $cursor], self::plain());
    }

    /**
     * Walk every page of GET /v1/companies.
     *
     * @param array{limit?: int, cursor?: string} $params
     *
     * @throws \CorvoNfse\CorvoApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = []): \Generator
    {
        return $this->http->iterate('/companies', $params, self::plain());
    }

    /**
     * GET /v1/companies/{id}
     *
     * @return Result<mixed>
     */
    public function get(string $id): Result
    {
        return $this->http->request('GET', '/companies/' . rawurlencode($id));
    }

    /**
     * PATCH /v1/companies/{id}
     *
     * @param array<string, mixed> $params `CompanyUpdateParams` (wire camelCase).
     *
     * @return Result<mixed>
     */
    public function update(string $id, array $params): Result
    {
        return $this->http->request('PATCH', '/companies/' . rawurlencode($id), json: $params);
    }

    /**
     * DELETE /v1/companies/{id} — 204 yields `new Result(null, null)`.
     *
     * @return Result<mixed>
     */
    public function remove(string $id): Result
    {
        return $this->http->request('DELETE', '/companies/' . rawurlencode($id));
    }

    /** @return \Closure(mixed): mixed */
    /**
     * GET /v1/companies/{id}/nfe-settings — what the company needs to issue NF-e and NFC-e, and what it still lacks.
     *
     * @param string|null $check `sefaz` asks the SEFAZ "Consulta Cadastro" now and fills `readiness`;
     *        without it `readiness` is the last answer kept (or null).
     *
     * @return Result<mixed> `NfeSettings`; read it with {@see \CorvoNfse\Types\NfeSettings::fromArray()}.
     */
    public function getNfeSettings(string $id, ?string $check = null): Result
    {
        return $this->http->request(
            'GET',
            '/companies/' . rawurlencode($id) . '/nfe-settings',
            query: ['check' => $check],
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
    public function updateNfeSettings(string $id, array $params): Result
    {
        return $this->http->request('PUT', '/companies/' . rawurlencode($id) . '/nfe-settings', json: $params);
    }

    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
