<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of GET /workspaces/usage.
 */
final readonly class WorkspaceUsageReport
{
    use Wire;

    /**
     * @param list<mixed> $workspaces
     */
    public function __construct(
        public string $periodStart,
        public string $periodEnd,
        /** Notes of the plan in the period; null with the key of a workspace that uses another plan. */
        public ?int $included,
        /** Notes used in the period, all rows together. */
        public int $used,
        public ?int $remaining,
        /**
         * One row per workspace: `{id, name, externalId, monthlyLimit, used, remaining, isPrincipal}`.
         *
         * @var list<mixed>
         */
        public array $workspaces,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'periodStart') ?? '',
            self::wireStr($data, 'periodEnd') ?? '',
            self::wireInt($data, 'included'),
            self::wireInt($data, 'used') ?? 0,
            self::wireInt($data, 'remaining'),
            array_values(self::wireArr($data, 'workspaces')),
        );
    }
}
