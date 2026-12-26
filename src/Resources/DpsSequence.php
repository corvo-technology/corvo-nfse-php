<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * DPS numbering of a company: continue it from the last note issued in another system.
 */
final class DpsSequence
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/companies/{id}/dps-sequence
     *
     * @return Result<mixed> `DpsSequence`: `{series, lastNumber}`.
     */
    public function get(string $companyId, ?string $workspaceId = null): Result
    {
        return $this->http->request('GET', self::path($companyId), workspaceId: $workspaceId);
    }

    /**
     * PUT /v1/companies/{id}/dps-sequence — error `DPS_NUMBER_BELOW_CURRENT` when the number goes back.
     *
     * @param int|null $lastNumber the last DPS number already used; the next note takes the following one.
     * @param string|null $series `1` to `99999`; it only changes before the first DPS number is reserved
     *        (`ERROR_DPS_SERIES_LOCKED`, `ERROR_DPS_SERIES_INVALID`), and its numbering starts from scratch.
     *
     * @return Result<mixed> `DpsSequence`.
     */
    public function set(string $companyId, ?int $lastNumber = null, ?string $series = null, ?string $workspaceId = null): Result
    {
        $body = [];
        if ($lastNumber !== null) {
            $body['lastNumber'] = $lastNumber;
        }
        if ($series !== null) {
            $body['series'] = $series;
        }

        return $this->http->request('PUT', self::path($companyId), json: $body !== [] ? $body : null, workspaceId: $workspaceId);
    }

    /**
     * POST /v1/companies/{id}/dps-sequence/check — ask the government which DPS numbers it already has.
     *
     * @return Result<mixed> `DpsNumberingCheck`: `{series, nextNumber, usedNumbers, suggestedNext, moreMayBeUsed, checkedAt}`.
     */
    public function check(string $companyId, ?string $workspaceId = null): Result
    {
        return $this->http->request('POST', self::path($companyId) . '/check', workspaceId: $workspaceId);
    }

    /**
     * POST /v1/companies/{id}/dps-sequence/confirm — confirm the numbering (and optionally move it).
     *
     * @param int|null $lastNumber the last number already used; omit it to keep the numbering as it is.
     *
     * @return Result<mixed> `DpsSequence`.
     */
    public function confirm(string $companyId, ?int $lastNumber = null, ?string $workspaceId = null): Result
    {
        return $this->http->request(
            'POST',
            self::path($companyId) . '/confirm',
            json: $lastNumber !== null ? ['lastNumber' => $lastNumber] : null,
            workspaceId: $workspaceId,
        );
    }

    private static function path(string $companyId): string
    {
        return '/companies/' . rawurlencode($companyId) . '/dps-sequence';
    }
}
