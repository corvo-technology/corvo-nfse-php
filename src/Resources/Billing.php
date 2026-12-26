<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Billing: plan/subscription snapshot and live usage quota.
 */
final class Billing
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * GET /v1/billing/plan — plan, subscription and usage snapshot (snake_case keys).
     *
     * `usage.avulso_balance` holds the loose notes; `subscription` has `stripe_portal_available`,
     * `stripe_subscription` and `pix_subscription`. A workspace without a plan gets a 404 with
     * `code: "NO_PLAN_ASSIGNED"`.
     *
     * @return Result<mixed>
     */
    public function plan(?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/billing/plan', workspaceId: $workspaceId);
    }

    /**
     * GET /v1/billing/usage — current quota status.
     *
     * @return Result<mixed>
     */
    public function usage(?string $workspaceId = null): Result
    {
        return $this->http->request('GET', '/billing/usage', workspaceId: $workspaceId);
    }
}
