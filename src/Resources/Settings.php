<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Workspace settings of the office mode (an accountant's office issues for many companies with one certificate).
 */
final class Settings
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/settings
     *
     * @return Result<mixed> `Settings`.
     */
    public function get(?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/settings', workspaceId: $workspaceId);
    }

    /**
     * PATCH /v1/settings — errors `ERROR_PROXY_MODE_UNAVAILABLE` and `ERROR_PROXY_MODE_IN_USE`.
     *
     * @param array{proxyMode?: bool, defaultDpsSeries?: string|null} $params `defaultDpsSeries: null` goes
     *        back to the default of the mode (2 in the office mode, 1 otherwise).
     *
     * @return Result<mixed> `Settings`.
     */
    public function update(array $params, ?string $workspaceId = null): Result
    {
        return $this->http->request('PATCH', '/settings', json: $params, workspaceId: $workspaceId);
    }
}
