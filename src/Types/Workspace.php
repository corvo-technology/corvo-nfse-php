<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of a workspace that uses your plan (`workspaces` resource).
 */
final readonly class Workspace
{
    use Wire;

    public function __construct(
        /** Send it as `workspaceId`. */
        public string $id,
        public string $name,
        /** Your own reference. */
        public ?string $externalId,
        /** Notes per billing period; null = no limit. */
        public ?int $monthlyLimit,
        /** Notes used in the current billing period. */
        public int $used,
        /** Notes left under `monthlyLimit`; null without a limit. */
        public ?int $remaining,
        public string $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'id') ?? '',
            self::wireStr($data, 'name') ?? '',
            self::wireStr($data, 'externalId'),
            self::wireInt($data, 'monthlyLimit'),
            self::wireInt($data, 'used') ?? 0,
            self::wireInt($data, 'remaining'),
            self::wireStr($data, 'createdAt') ?? '',
        );
    }
}
