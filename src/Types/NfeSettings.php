<?php

declare(strict_types=1);

namespace CorvoNfse\Types;

/**
 * Wire mirror of the NF-e/NFC-e settings of a company.
 */
final readonly class NfeSettings
{
    use Wire;

    /**
     * @param list<string> $missing what the company still lacks to issue (`address_street`, `state_registration`, `crt`, ...).
     * @param array<mixed>|null $readiness can the company issue? `{ready, status, message, ...}`; null when never checked.
     */
    public function __construct(
        public string $companyId,
        public ?string $stateRegistration,
        /** 1 Simples Nacional, 4 MEI. */
        public ?int $crt,
        public int $defaultSeries,
        public int $nfceDefaultSeries,
        public string $defaultNatOp,
        /** `102`, `101`, `400` or `500`. */
        public string $defaultCsosn,
        /** Credit rate of the Simples Nacional (percent); needed to issue with CSOSN 101. */
        public ?float $pCredSN,
        public int $defaultOrigin,
        public string $defaultPisCst,
        public string $defaultCofinsCst,
        public ?string $enabledAt,
        public array $missing,
        /** Set only by `PUT`: the SEFAZ says the IE just saved will be refused. */
        public ?string $registrationWarning,
        public ?array $readiness,
    ) {
    }

    /**
     * @param array<string, mixed> $data raw entity as returned by the API.
     */
    public static function fromArray(array $data): self
    {
        $missing = [];
        foreach (self::wireArr($data, 'missing') as $gap) {
            if (is_string($gap)) {
                $missing[] = $gap;
            }
        }
        $readiness = $data['readiness'] ?? null;

        return new self(
            self::wireStr($data, 'companyId') ?? '',
            self::wireStr($data, 'stateRegistration'),
            self::wireInt($data, 'crt'),
            self::wireInt($data, 'defaultSeries') ?? 1,
            self::wireInt($data, 'nfceDefaultSeries') ?? 1,
            self::wireStr($data, 'defaultNatOp') ?? '',
            self::wireStr($data, 'defaultCsosn') ?? '102',
            self::wireFloat($data, 'pCredSN'),
            self::wireInt($data, 'defaultOrigin') ?? 0,
            self::wireStr($data, 'defaultPisCst') ?? '49',
            self::wireStr($data, 'defaultCofinsCst') ?? '49',
            self::wireStr($data, 'enabledAt'),
            $missing,
            self::wireStr($data, 'registrationWarning'),
            is_array($readiness) ? $readiness : null,
        );
    }
}
