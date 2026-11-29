<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the check of the DPS numbering of a company with the government.
 */
final readonly class DpsNumberingCheck
{
    use Wire;

    /**
     * @param list<int> $usedNumbers numbers, from `nextNumber` on, that the government already has.
     */
    public function __construct(
        public string $series,
        public int $nextNumber,
        public array $usedNumbers,
        /** First number that is free for sure. */
        public int $suggestedNext,
        /** True when every number asked was used, so more may be used after `suggestedNext`. */
        public bool $moreMayBeUsed,
        public ?string $checkedAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        $used = [];
        foreach (self::wireArr($data, 'usedNumbers') as $number) {
            if (is_int($number)) {
                $used[] = $number;
            }
        }

        return new self(
            self::wireStr($data, 'series') ?? '',
            self::wireInt($data, 'nextNumber') ?? 0,
            $used,
            self::wireInt($data, 'suggestedNext') ?? 0,
            self::wireBool($data, 'moreMayBeUsed') ?? false,
            self::wireStr($data, 'checkedAt'),
        );
    }
}
