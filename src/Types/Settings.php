<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the workspace settings of the office mode (`/settings`).
 */
final readonly class Settings
{
    use Wire;

    public function __construct(
        public bool $proxyMode,
        public bool $proxyModeAvailable,
        /** Null: the default of the mode. */
        public ?string $defaultDpsSeries,
        /** The series a new company really gets. */
        public string $effectiveDefaultDpsSeries,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            self::wireBool($data, 'proxyMode') ?? false,
            self::wireBool($data, 'proxyModeAvailable') ?? false,
            self::wireStr($data, 'defaultDpsSeries'),
            self::wireStr($data, 'effectiveDefaultDpsSeries') ?? '',
        );
    }
}
