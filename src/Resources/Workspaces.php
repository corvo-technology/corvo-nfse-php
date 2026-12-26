<?php

declare(strict_types=1);

namespace CorvoNfse\Resources;

use CorvoNfse\Result;
use CorvoNfse\Transport;

/**
 * Workspaces: one for each company or client of your system, all using your plan. Needs a `full_access` key.
 *
 * These routes are about your plan, so they never send `Corvo-Workspace`, even on a client that has a
 * workspace. To act inside one, pass its `id` as `workspaceId` to the other resources.
 * Read the answers with {@see \CorvoNfse\Types\Workspace} and {@see \CorvoNfse\Types\WorkspaceUsageReport}.
 */
final class Workspaces
{
    public function __construct(private readonly Transport $http)
    {
    }

    /**
     * POST /v1/workspaces — answers the new workspace (`201`), or the existing one, unchanged, when the same
     * `externalId` or idempotency key already made it (`200`). No API key is created: keep using yours.
     * Needs an active paid plan, with a test key too (`403` `ERROR_WORKSPACE_PLAN_REQUIRED`).
     *
     * @param array{name: string, externalId?: string, monthlyLimit?: int|null} $params `name` has 2 to 60
     *        characters; `externalId` is your own reference; `monthlyLimit` caps the notes per billing period.
     * @param string|null $idempotencyKey safe retry key; sent as `Idempotency-Key`.
     *
     * @return Result<mixed> `Workspace`.
     */
    public function create(array $params, ?string $idempotencyKey = null): Result
    {
        return $this->http->request('POST', '/workspaces', json: $params, idempotencyKey: $idempotencyKey);
    }

    /**
     * GET /v1/workspaces — cursor-paginated, newest first. The workspace of the plan itself is not listed.
     *
     * @param array{externalId?: string, limit?: int, cursor?: string} $params `limit`: 1 to 1000 (default 50).
     *
     * @return Result<mixed> array{data: list<mixed>, pagination: array<string, mixed>} of `Workspace`.
     */
    public function list(array $params = []): Result
    {
        return $this->http->list('/workspaces', $params, self::plain());
    }

    /**
     * Walk every page of GET /v1/workspaces.
     *
     * @param array{externalId?: string, limit?: int, cursor?: string} $params
     *
     * @throws \CorvoNfse\CorvoApiError on a page failure.
     *
     * @return \Generator<int, mixed>
     */
    public function iterate(array $params = []): \Generator
    {
        return $this->http->iterate('/workspaces', $params, self::plain());
    }

    /**
     * GET /v1/workspaces/{id} — `404` `ERROR_WORKSPACE_NOT_FOUND` for one that does not use your plan.
     *
     * @return Result<mixed> `Workspace`.
     */
    public function get(string $id): Result
    {
        return $this->http->request('GET', '/workspaces/' . rawurlencode($id));
    }

    /**
     * PATCH /v1/workspaces/{id} — only the keys you send change. Leave `monthlyLimit` out to keep the limit;
     * send `'monthlyLimit' => null` to remove it.
     *
     * @param array{name?: string, externalId?: string, monthlyLimit?: int|null} $params
     *
     * @return Result<mixed> `Workspace`.
     */
    public function update(string $id, array $params): Result
    {
        return $this->http->request('PATCH', '/workspaces/' . rawurlencode($id), json: $params);
    }

    /**
     * GET /v1/workspaces/usage — notes used in the billing period: the totals of the plan and one row per
     * workspace (with the key of a workspace that uses another plan, only its own).
     *
     * @return Result<mixed> `WorkspaceUsageReport`.
     */
    public function usage(): Result
    {
        return $this->http->request('GET', '/workspaces/usage');
    }

    /** @return \Closure(mixed): mixed */
    private static function plain(): \Closure
    {
        return static fn (mixed $item): mixed => $item;
    }
}
