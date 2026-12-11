<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Character;

use App\Domain\Character\CombatRatingConfig;
use PHPUnit\Framework\TestCase;

class CombatRatingConfigTest extends TestCase
{
    public function test_rating_curve_constants_are_loaded_separately_from_prng_settings(): void
    {
        $config = CombatRatingConfig::fromArray([
            'dodge' => ['k' => 180],
            'critical_hit' => ['k' => 210],
            'parry' => ['k' => 140],
        ]);

        self::assertSame(180.0, $config->dodgeK);
        self::assertSame(210.0, $config->critK);
        self::assertSame(140.0, $config->parryK);
    }
}
