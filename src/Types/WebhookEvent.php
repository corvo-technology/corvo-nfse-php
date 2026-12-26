<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the event envelope a webhook endpoint receives (also `WebhookDelivery::$payload`).
 * Verify the signature of the raw body with {@see \CorvoNfse\Webhooks::verifySignature()} first.
 */
final readonly class WebhookEvent
{
    use Wire;

    /**
     * @param array<mixed> $data
     */
    public function __construct(
        /** Deduplicate by it: the same event can arrive twice. */
        public string $id,
        public string $type,
        public string $environment,
        public string $createdAt,
        /** @var array<mixed> */
        public array $data,
        /** The workspace where the event happened; null on events stored before contract 0.7.0. */
        public ?string $workspaceId = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data the decoded body of the delivery.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireStr($data, 'id') ?? '',
            self::wireStr($data, 'type') ?? '',
            self::wireStr($data, 'environment') ?? '',
            self::wireStr($data, 'createdAt') ?? '',
            self::wireArr($data, 'data'),
            self::wireStr($data, 'workspaceId'),
        );
    }
}
