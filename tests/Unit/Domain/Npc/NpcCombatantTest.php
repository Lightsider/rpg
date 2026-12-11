<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Npc;

use App\Domain\Equipment\Equipment;
use App\Domain\Npc\NpcCombatant;
use App\Domain\Npc\NpcType;
use PHPUnit\Framework\TestCase;

class NpcCombatantTest extends TestCase
{
    public function test_reset_all_streaks_includes_parry(): void
    {
        $npc = new NpcCombatant(
            id: 1,
            name: 'Training Dummy',
            type: NpcType::HUMANOID,
            strength: 1,
            agility: 1,
            constitution: 1,
            wit: 1,
            maxHp: 10,
            currentHp: 10,
            equipment: new Equipment(),
        );
        $npc->recordDodgeFailure();
        $npc->recordCritFailure();
        $npc->recordMaxDamageFailure();
        $npc->recordPenetrationFailure();
        $npc->incrementParryFailStreak();

        $npc->resetAllStreaks();

        self::assertSame(0, $npc->getDodgeFailStreak());
        self::assertSame(0, $npc->getCritFailStreak());
        self::assertSame(0, $npc->getMaxDamageFailStreak());
        self::assertSame(0, $npc->getPenetrationFailStreak());
        self::assertSame(0, $npc->getParryFailStreak());
        self::assertSame(0, $npc->getParrySuccessStreak());
    }
}
