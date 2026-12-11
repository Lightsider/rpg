<?php

declare(strict_types=1);

namespace App\Domain\Character;

/** Base rating-curve constants, separate from per-roll PRNG settings. */
final class CombatRatingConfig
{
    public const float DEFAULT_DODGE_K = 150.0;
    public const float DEFAULT_CRIT_K = 150.0;
    public const float DEFAULT_PARRY_K = 120.0;

    public function __construct(
        public readonly float $dodgeK = self::DEFAULT_DODGE_K,
        public readonly float $critK = self::DEFAULT_CRIT_K,
        public readonly float $parryK = self::DEFAULT_PARRY_K,
    ) {
    }

    public static function fromArray(array $config): self
    {
        return new self(
            dodgeK: (float) ($config['dodge']['k'] ?? self::DEFAULT_DODGE_K),
            critK: (float) ($config['critical_hit']['k'] ?? self::DEFAULT_CRIT_K),
            parryK: (float) ($config['parry']['k'] ?? self::DEFAULT_PARRY_K),
        );
    }
}
