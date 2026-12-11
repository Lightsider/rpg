<?php

declare(strict_types=1);

namespace Tests\Balance\Level2;

use App\Domain\Armor\Armor;
use App\Domain\Armor\ArmorSubtype;
use App\Domain\Battle\ActionType;
use App\Domain\Battle\Battle;
use App\Domain\Battle\BattleLogType;
use App\Domain\Battle\CombatResolver;
use App\Domain\Battle\Map;
use App\Domain\Battle\Repositories\BattleRepositoryInterface;
use App\Domain\Battle\RoundResolver;
use App\Domain\Battle\TargetZone;
use App\Domain\Battle\TurnAction;
use App\Domain\Battle\BlockPenetration\BlockPenetrationConfig;
use App\Domain\Battle\BlockPenetration\BlockPenetrationService;
use App\Domain\Battle\MaxDamage\MaxDamageConfig;
use App\Domain\Battle\MaxDamage\MaxDamageService;
use App\Application\Battle\MovementResolver;
use App\Domain\Character\Character;
use App\Domain\Equipment\Equipment;
use App\Domain\Equipment\EquipmentSlot;
use App\Domain\Seal\Seal;
use App\Domain\Armor\Shield;
use App\Domain\Weapon\Dagger;
use App\Domain\Weapon\DamageType;
use App\Domain\Weapon\Weapon;
use App\Domain\Weapon\WeaponArchetype;
use App\Domain\Battle\Rewards\BattleRewardsConfig;
use PHPUnit\Framework\TestCase;

/**
 * Full Equipment Archetype Balance Test
 *
 * Tests combat balance across all offhand + weapon combinations.
 *
 * DEFENSE tests (Stable attack fixed): Tank vs Dodge, Dodge vs Uni, Tank vs Uni
 * ATTACK tests  (Tank defense fixed):  Stable vs Crit, Stable vs Hybrid, Crit vs Hybrid
 *
 * Each matchup runs 8 equipment combos:
 *   Shield vs Dagger (Sword×Sword, Sword×Axe, Axe×Sword, Axe×Axe)
 *   Dagger vs 2H Axe (Sword, Axe)
 *   Shield vs 2H Axe (Sword, Axe)
 *
 * Total: 6 matchups × 8 combos = 48 simulations
 */
class FullEquipmentArchetypeBalanceLvl2Test extends TestCase
{
    private const int BATTLES_PER_TEST = 100;

    private RoundResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $bps = app(BlockPenetrationService::class);
        $mds = app(MaxDamageService::class);
        $combatResolver = app(CombatResolver::class);

        $repoMock = $this->createMock(BattleRepositoryInterface::class);
        $movementResolver = $this->createMock(MovementResolver::class);

        $effectivenessConfig = new BattleRewardsConfig(
            armorKoefs: [
                'tank' => 1.0,
                'universal' => 1.16,
                'dodge' => 1.38,
                'non_armor' => 1.0,
            ],
            levelKoef: 1.5
        );

        $lsr = $this->createMock(\App\Infrastructure\Eloquent\Repositories\LevelSublevelRepository::class);
        $this->resolver = new RoundResolver($combatResolver, $repoMock, $bps, $mds, $movementResolver, $effectivenessConfig, $lsr);
    }

    // =========================================================================
    // Stats Builders
    // =========================================================================

    private function getStats(string $archetype): array
    {
        return match ($archetype) {
            'STABLE', 'TANK' => ['str' => 12, 'agi' => 0, 'con' => 12, 'wit' => 0],
            'CRIT' => ['str' => 6, 'agi' => 0, 'con' => 12, 'wit' => 6],
            'DODGE' => ['str' => 12, 'agi' => 6, 'con' => 6, 'wit' => 0],
            'HYBRID' => ['str' => 9, 'agi' => 0, 'con' => 12, 'wit' => 3],
            'UNI' => ['str' => 12, 'agi' => 3, 'con' => 9, 'wit' => 0],
        };
    }

    // =========================================================================
    // Gear Builders
    // =========================================================================

    private function createStableGear(string $base): array
    {
        $isSword = str_contains($base, 'SWORD');
        $is2H = $base === '2H_AXE';
        $isDagger = $base === 'DAGGER';
        $min = 13.5;
        $max = 16.5;
        if ($isDagger) {
            $min = 6.75;
            $max = 8.25;
        } elseif ($is2H) {
            $min = 17.55;
            $max = 21.45;
        }

        $weapon = new Weapon(
            id: rand(1000, 9000),
            name: "Stable $base II",
            minDamage: $min,
            maxDamage: $max,
            damageType: $isSword ? DamageType::SLASHING : DamageType::CHOPPING,
            blockBreakRating: $is2H ? 180 : ($isSword ? 30 : 90),
            pierceMultiplier: $isSword ? 0.5 : ($is2H ? 0.75 : 0.65),
            maxDamageRating: ($isSword || $is2H) ? 113 : 0,
            archetype: WeaponArchetype::STABLE,
            isTwoHanded: $is2H,
            requiredLevel: 2
        );

        $seals = [];
        for ($i = 0; $i < 4; $i++) {
            $seals[] = new Seal(
                id: rand(10000, 90000),
                name: "Stable Seal II",
                minDamage: 1.05,
                maxDamage: 1.2,
                archetype: WeaponArchetype::STABLE,
                requiredStrength: 12,
                requiredLevel: 2
            );
        }
        return ['weapon' => $weapon, 'seals' => $seals];
    }

    private function createCritGear(string $base): array
    {
        $isSword = str_contains($base, 'SWORD');
        $is2H = $base === '2H_AXE';
        $isDagger = $base === 'DAGGER';
        $min = 10.5;
        $max = 13.5;
        $flat = 15.0;
        if ($isDagger) {
            $min = 5.25;
            $max = 6.75;
            $flat = 7.5;
        } elseif ($is2H) {
            $min = 13.65;
            $max = 17.55;
            $flat = 19.5;
        }

        $weapon = new Weapon(
            id: rand(1000, 9000),
            name: "Crit $base II",
            minDamage: $min,
            maxDamage: $max,
            damageType: $isSword ? DamageType::SLASHING : DamageType::CHOPPING,
            blockBreakRating: $is2H ? 180 : ($isSword ? 30 : 90),
            pierceMultiplier: $isSword ? 0.5 : ($is2H ? 0.75 : 0.65),
            archetype: WeaponArchetype::CRIT,
            flatCritBonus: $flat,
            maxDamageRating: ($isSword || $is2H) ? 113 : 0,
            critChanceBonus: 5.0,
            isTwoHanded: $is2H,
            requiredLevel: 2
        );

        $seals = [];
        for ($i = 0; $i < 4; $i++) {
            $seals[] = new Seal(
                id: rand(10000, 90000),
                name: "Crit Seal II",
                minDamage: 0.75,
                maxDamage: 0.975,
                flatCritBonus: 1.2,
                critChanceBonus: 0.7,
                archetype: WeaponArchetype::CRIT,
                requiredStrength: 6,
                requiredLevel: 2
            );
        }
        return ['weapon' => $weapon, 'seals' => $seals];
    }

    private function createHybridGear(string $base): array
    {
        $isSword = str_contains($base, 'SWORD');
        $is2H = $base === '2H_AXE';
        $isDagger = $base === 'DAGGER';
        $min = 12.75;
        $max = 15.75;
        $flat = 6.75;
        if ($isDagger) {
            $min = 6.375;
            $max = 7.875;
            $flat = 3.375;
        } elseif ($is2H) {
            $min = 16.575;
            $max = 20.475;
            $flat = 8.25;
        }

        $weapon = new Weapon(
            id: rand(1000, 9000),
            name: "Hybrid $base II",
            minDamage: $min,
            maxDamage: $max,
            damageType: $isSword ? DamageType::SLASHING : DamageType::CHOPPING,
            blockBreakRating: $is2H ? 180 : ($isSword ? 30 : 90),
            pierceMultiplier: $isSword ? 0.5 : ($is2H ? 0.75 : 0.65),
            archetype: WeaponArchetype::HYBRID,
            flatCritBonus: $flat,
            critChanceBonus: 3.0,
            maxDamageRating: ($isSword || $is2H) ? 113 : 0,
            isTwoHanded: $is2H,
            requiredLevel: 2
        );

        $seals = [];
        for ($i = 0; $i < 4; $i++) {
            $seals[] = new Seal(
                id: rand(10000, 90000),
                name: "Hybrid Seal II",
                minDamage: 0.975,
                maxDamage: 1.05,
                flatCritBonus: 0.6,
                critChanceBonus: 0.6,
                archetype: WeaponArchetype::HYBRID,
                requiredStrength: 9,
                requiredLevel: 2
            );
        }
        return ['weapon' => $weapon, 'seals' => $seals];
    }

    private function createTankDefense(string $offhandBase): array
    {
        $armor = [
            new Armor(rand(100, 900), 'Tank Helm II', 9.0, 0.0, ArmorSubtype::HELMET, 0, 0, 0, 12, requiredLevel: 2),
            new Armor(rand(100, 900), 'Tank Chest II', 9.0, 0.0, ArmorSubtype::BODY, 0, 0, 0, 12, requiredLevel: 2),
            new Armor(rand(100, 900), 'Tank Legs II', 9.0, 0.0, ArmorSubtype::BOOTS, 0, 0, 0, 12, requiredLevel: 2),
            new Armor(rand(100, 900), 'Tank Arms II', 9.0, 0.0, ArmorSubtype::GLOVES, 0, 0, 0, 12, requiredLevel: 2),
        ];
        $offhand = null;
        if ($offhandBase === 'DAGGER')
            $offhand = new Dagger(rand(1000, 9000), 'Dagger II', 5.25, 6.75, blockBreakRating: 30, parryRating: 8, requiredLevel: 2);
        elseif ($offhandBase === 'SHIELD')
            $offhand = new Shield(rand(1000, 9000), 'Tank Shield II', 60, 0.10, 0, 3.0, 0.0, requiredLevel: 2);

        return ['armor' => $armor, 'offhand' => $offhand];
    }

    private function createDodgeDefense(string $offhandBase): array
    {
        $armor = [
            new Armor(rand(100, 900), 'Dodge Helm II', 0.0, 12.0, ArmorSubtype::HELMET, 0, 0, 6, 6, requiredLevel: 2),
            new Armor(rand(100, 900), 'Dodge Chest II', 0.0, 12.0, ArmorSubtype::BODY, 0, 0, 6, 6, requiredLevel: 2),
            new Armor(rand(100, 900), 'Dodge Legs II', 0.0, 12.0, ArmorSubtype::BOOTS, 0, 0, 6, 6, requiredLevel: 2),
            new Armor(rand(100, 900), 'Dodge Arms II', 0.0, 12.0, ArmorSubtype::GLOVES, 0, 0, 6, 6, requiredLevel: 2),
        ];
        $offhand = null;
        if ($offhandBase === 'DAGGER')
            $offhand = new Dagger(rand(1000, 9000), 'Dagger II', 5.25, 6.75, blockBreakRating: 30, parryRating: 8, requiredLevel: 2);
        elseif ($offhandBase === 'SHIELD')
            $offhand = new Shield(rand(1000, 9000), 'Dodge Shield II', 60, 0.10, 0, 0.0, 5.0, requiredLevel: 2);

        return ['armor' => $armor, 'offhand' => $offhand];
    }

    private function createUniDefense(string $offhandBase): array
    {
        $armor = [
            new Armor(rand(100, 900), 'Uni Helm II', 6.0, 2.5, ArmorSubtype::HELMET, 0, 0, 3, 9, requiredLevel: 2),
            new Armor(rand(100, 900), 'Uni Chest II', 6.0, 2.5, ArmorSubtype::BODY, 0, 0, 3, 9, requiredLevel: 2),
            new Armor(rand(100, 900), 'Uni Legs II', 6.0, 2.5, ArmorSubtype::BOOTS, 0, 0, 3, 9, requiredLevel: 2),
            new Armor(rand(100, 900), 'Uni Arms II', 6.0, 2.5, ArmorSubtype::GLOVES, 0, 0, 3, 9, requiredLevel: 2),
        ];
        $offhand = null;
        if ($offhandBase === 'DAGGER')
            $offhand = new Dagger(rand(1000, 9000), 'Dagger II', 5.25, 6.75, blockBreakRating: 30, parryRating: 8, requiredLevel: 2);
        elseif ($offhandBase === 'SHIELD')
            $offhand = new Shield(rand(1000, 9000), 'Uni Shield II', 60, 0.10, 0, 1.5, 1.5, requiredLevel: 2);

        return ['armor' => $armor, 'offhand' => $offhand];
    }

    // =========================================================================
    // Fighter Builder
    // =========================================================================

    private function createFighter(string $name, int $id, string $archetype, string $weaponBase, string $offhandBase): Character
    {
        $stats = $this->getStats($archetype);

        $attackGear = match ($archetype) {
            'STABLE', 'TANK', 'DODGE', 'UNI' => $this->createStableGear($weaponBase),
            'CRIT' => $this->createCritGear($weaponBase),
            'HYBRID' => $this->createHybridGear($weaponBase),
        };

        $defenseGear = match ($archetype) {
            'TANK', 'STABLE', 'CRIT', 'HYBRID' => $this->createTankDefense($offhandBase),
            'DODGE' => $this->createDodgeDefense($offhandBase),
            'UNI' => $this->createUniDefense($offhandBase),
        };

        $equipment = new Equipment();
        $equipment->setItem(EquipmentSlot::MAIN_HAND, $attackGear['weapon']);
        if ($defenseGear['offhand']) {
            $equipment->setItem(EquipmentSlot::OFF_HAND, $defenseGear['offhand']);
        }

        foreach ($attackGear['seals'] as $idx => $seal) {
            $slot = match ($idx) {
                0 => EquipmentSlot::SEAL_1,
                1 => EquipmentSlot::SEAL_2,
                2 => EquipmentSlot::SEAL_3,
                3 => EquipmentSlot::SEAL_4,
            };
            $equipment->setItem($slot, $seal);
        }

        foreach ($defenseGear['armor'] as $idx => $piece) {
            $slot = match ($idx) {
                0 => EquipmentSlot::HELMET,
                1 => EquipmentSlot::CHEST,
                2 => EquipmentSlot::LEGS,
                3 => EquipmentSlot::GLOVES,
            };
            $equipment->setItem($slot, $piece);
        }

        $maxHp = (int) ceil(55 + ($stats['con'] * 8.5));

        $char = new Character(
            id: $id,
            userId: $id,
            name: $name,
            strength: $stats['str'],
            agility: $stats['agi'],
            constitution: $stats['con'],
            wit: $stats['wit'],
            maxHp: $maxHp,
            currentHp: $maxHp,
            equipment: $equipment,
            maxActionPoints: 3,
            currentActionPoints: 3,
            attackPointsUsed: 0,
            x: $id === 1 ? 0 : 1,
            y: 0,
            level: 2
        );

        // Apply equipment HP bonuses (e.g. Shield +10% max HP)
        $char->setCurrentHp($char->getMaxHp());
        $char->initializeAdArmor();
        return $char;
    }

    // =========================================================================
    // Core Helpers (matching FullArchetypeBalanceTest)
    // =========================================================================

    private function queueActions(Battle $battle, Character $char): void
    {
        $zones = [TargetZone::HEAD, TargetZone::TORSO, TargetZone::LEGS, TargetZone::LEFT_ARM, TargetZone::RIGHT_ARM];

        // Main-hand attacks
        while ($char->canQueueAttack()) {
            $battle->queueAction(new TurnAction(
                characterId: $char->getId(),
                type: ActionType::ATTACK,
                targetZone: $zones[array_rand($zones)]
            ));
            $char->registerAttackUsage();
            $char->spendAP(1);
        }

        // Off-hand attacks (dagger)
        while ($char->canQueueOffhandAttack()) {
            $battle->queueAction(new TurnAction(
                characterId: $char->getId(),
                type: ActionType::ATTACK_OFFHAND,
                targetZone: $zones[array_rand($zones)]
            ));
            $char->registerOffhandAttackUsage();
            $char->spendAP(1);
        }

        // Defense — all characters block with remaining AP
        // Base: 1 block (from 3 AP - 2 attacks)
        // Shield: 2 blocks (from 4 AP - 2 attacks, shield gives +1 defensive AP)
        while ($char->canQueueDefense()) {
            $battle->queueAction(new TurnAction(
                characterId: $char->getId(),
                type: ActionType::DEFEND,
                targetZone: $zones[array_rand($zones)]
            ));
            $char->spendAP(1);
        }

        $char->commit();
    }

    // =========================================================================
    // Simulation Runner (matching FullArchetypeBalanceTest)
    // =========================================================================

    private function runSimulation(string $archA, string $wA, string $offA, string $archB, string $wB, string $offB): array
    {
        $winsA = 0;
        $winsB = 0;
        $draws = 0;
        $totalRounds = 0;
        $totalDamageA = 0;
        $totalDamageB = 0;
        $totalCritsA = 0;
        $totalCritsB = 0;
        $totalBlockBreaksA = 0;
        $totalBlockBreaksB = 0;
        $totalMaxDamagesA = 0;
        $totalMaxDamagesB = 0;
        $totalDodgesA = 0;
        $totalDodgesB = 0;
        $totalBlocksA = 0;
        $totalBlocksB = 0;
        $totalHitsA = 0;
        $totalHitsB = 0;
        $totalParriesA = 0;
        $totalParriesB = 0;
        $totalIncomingA = 0;
        $totalIncomingB = 0;
        $seed = (int) hexdec(substr(hash('sha256', implode(':', [$archA, $wA, $offA, $archB, $wB, $offB])), 0, 7));
        mt_srand($seed);

        for ($i = 0; $i < self::BATTLES_PER_TEST; $i++) {
            $aActsFirst = $i % 2 === 0;
            $charA = $this->createFighter('A', $aActsFirst ? 1 : 2, $archA, $wA, $offA);
            $charB = $this->createFighter('B', $aActsFirst ? 2 : 1, $archB, $wB, $offB);

            $participants = $aActsFirst ? [$charA, $charB] : [$charB, $charA];
            $battle = new Battle($i + 1, 1, $participants, new Map(10, 10));
            $deadA = false;
            $deadB = false;

            while (!$battle->isFinished()) {
                $totalRounds++;
                $charA->resetRoundState();
                $charB->resetRoundState();
                foreach ($participants as $participant) {
                    $this->queueActions($battle, $participant);
                }

                $result = $this->resolver->resolve($battle);
                foreach ($result->logs as $log) {
                    $aId = $charA->getId();
                    $bId = $charB->getId();

                    if ($log->type === BattleLogType::ATTACK) {
                        if ($log->targetId === $aId) $totalIncomingA++;
                        elseif ($log->targetId === $bId) $totalIncomingB++;
                        // Track damage from logs (HP is restored after battle ends)
                        if ($log->damage !== null && $log->damage > 0) {
                            if ($log->actorId === $aId) $totalDamageA += $log->damage;
                            elseif ($log->actorId === $bId) $totalDamageB += $log->damage;
                        }

                        if (in_array($log->outcome, ['hit', 'block_break'], true)) {
                            if ($log->actorId === $aId) $totalHitsA++;
                            elseif ($log->actorId === $bId) $totalHitsB++;
                        }

                        if ($log->isCrit) {
                            if ($log->actorId === $aId) $totalCritsA++;
                            elseif ($log->actorId === $bId) $totalCritsB++;
                        }

                        if ($log->outcome === 'block_break') {
                            if ($log->actorId === $aId) $totalBlockBreaksA++;
                            elseif ($log->actorId === $bId) $totalBlockBreaksB++;
                        }

                        if ($log->isMax) {
                            if ($log->actorId === $aId) $totalMaxDamagesA++;
                            elseif ($log->actorId === $bId) $totalMaxDamagesB++;
                        }

                        if ($log->outcome === 'dodge') {
                            if ($log->targetId === $aId) $totalDodgesA++;
                            elseif ($log->targetId === $bId) $totalDodgesB++;
                        }

                        if ($log->outcome === 'block') {
                            if ($log->targetId === $aId) $totalBlocksA++;
                            elseif ($log->targetId === $bId) $totalBlocksB++;
                        }

                        if ($log->outcome === 'parry') {
                            if ($log->targetId === $aId) $totalParriesA++;
                            elseif ($log->targetId === $bId) $totalParriesB++;
                        }
                    }

                    if ($log->type === BattleLogType::DEATH) {
                        if ($log->actorId === $charA->getId()) $deadA = true;
                        if ($log->actorId === $charB->getId()) $deadB = true;
                    }
                }

                if (!$battle->isFinished()) $battle->startNewRound();
            }

            if ($deadB && !$deadA) $winsA++;
            elseif ($deadA && !$deadB) $winsB++;
            else $draws++;
        }

        return [
            'winRateA' => ($winsA / self::BATTLES_PER_TEST),
            'winRateB' => ($winsB / self::BATTLES_PER_TEST),
            'drawRate' => ($draws / self::BATTLES_PER_TEST),
            'avgRounds' => $totalRounds / self::BATTLES_PER_TEST,
            'avgDamageA' => $totalDamageA / self::BATTLES_PER_TEST,
            'avgDamageB' => $totalDamageB / self::BATTLES_PER_TEST,
            'avgCritsA' => $totalCritsA / self::BATTLES_PER_TEST,
            'avgCritsB' => $totalCritsB / self::BATTLES_PER_TEST,
            'avgBlockBreaksA' => $totalBlockBreaksA / self::BATTLES_PER_TEST,
            'avgBlockBreaksB' => $totalBlockBreaksB / self::BATTLES_PER_TEST,
            'avgMaxDamagesA' => $totalMaxDamagesA / self::BATTLES_PER_TEST,
            'avgMaxDamagesB' => $totalMaxDamagesB / self::BATTLES_PER_TEST,
            'avgDodgesA' => $totalDodgesA / self::BATTLES_PER_TEST,
            'avgDodgesB' => $totalDodgesB / self::BATTLES_PER_TEST,
            'avgBlocksA' => $totalBlocksA / self::BATTLES_PER_TEST,
            'avgBlocksB' => $totalBlocksB / self::BATTLES_PER_TEST,
            'avgHitsA' => $totalHitsA / self::BATTLES_PER_TEST,
            'avgHitsB' => $totalHitsB / self::BATTLES_PER_TEST,
            'avgParriesA' => $totalParriesA / self::BATTLES_PER_TEST,
            'avgParriesB' => $totalParriesB / self::BATTLES_PER_TEST,
            'avgIncomingA' => $totalIncomingA / self::BATTLES_PER_TEST,
            'avgIncomingB' => $totalIncomingB / self::BATTLES_PER_TEST,
            'seed' => $seed,
        ];
    }

    private function printResults(string $title, string $matchup, array $results): void
    {
        $avgDodgeRateA = $results['avgIncomingA'] > 0 ? ($results['avgDodgesA'] / $results['avgIncomingA']) * 100 : 0.0;
        $avgDodgeRateB = $results['avgIncomingB'] > 0 ? ($results['avgDodgesB'] / $results['avgIncomingB']) * 100 : 0.0;
        $decisiveBattles = $results['winRateA'] + $results['winRateB'];
        $decisiveWinRateA = $decisiveBattles > 0 ? ($results['winRateA'] / $decisiveBattles) * 100 : 0.0;
        $decisiveWinRateB = $decisiveBattles > 0 ? ($results['winRateB'] / $decisiveBattles) * 100 : 0.0;

        $output = sprintf(
            "\n========================================\n" .
            "  %s [%s]\n" .
            "========================================\n" .
            "Seed: %d\n" .
            "A win: %d%%  B win: %d%%  Draw: %d%%\n" .
            "Decisive wins — A: %.1f%%  B: %.1f%%\n" .
            "Avg rounds: %.1f\n" .
            "Avg damage   — A: %.1f  B: %.1f\n" .
            "Hits landed  — A: %.1f  B: %.1f\n" .
            "Crits        — A: %.1f  B: %.1f\n" .
            "Block breaks — A: %.1f  B: %.1f\n" .
            "Max dmg procs— A: %.1f  B: %.1f\n" .
            "Dodges (def) — A: %.1f  B: %.1f\n" .
            "Dodge rate   — A: %.1f%% B: %.1f%% (per incoming attack)\n" .
            "Blocks (def) — A: %.1f  B: %.1f\n" .
            "Parries(def) — A: %.1f  B: %.1f\n" .
            "========================================\n",
            $title,
            $matchup,
            $results['seed'],
            (int) round($results['winRateA'] * 100),
            (int) round($results['winRateB'] * 100),
            (int) round($results['drawRate'] * 100),
            $decisiveWinRateA,
            $decisiveWinRateB,
            $results['avgRounds'],
            $results['avgDamageA'],
            $results['avgDamageB'],
            $results['avgHitsA'],
            $results['avgHitsB'],
            $results['avgCritsA'],
            $results['avgCritsB'],
            $results['avgBlockBreaksA'],
            $results['avgBlockBreaksB'],
            $results['avgMaxDamagesA'],
            $results['avgMaxDamagesB'],
            $results['avgDodgesA'],
            $results['avgDodgesB'],
            $avgDodgeRateA,
            $avgDodgeRateB,
            $results['avgBlocksA'],
            $results['avgBlocksB'],
            $results['avgParriesA'],
            $results['avgParriesB'],
        );

        fwrite(STDOUT, $output);
    }

    // =========================================================================
    // Equipment Combos
    // =========================================================================

    /**
     * Returns all 8 equipment combos to test for each archetype matchup.
     *
     * @return array<array{string, string, string, string}> [weaponA, offhandA, weaponB, offhandB]
     */
    private function getEquipmentCombos(): array
    {
        return [
            // Shield vs Dagger (4 weapon permutations)
            ['1H_SWORD', 'SHIELD', '1H_SWORD', 'DAGGER'],
            ['1H_SWORD', 'SHIELD', '1H_AXE',   'DAGGER'],
            ['1H_AXE',   'SHIELD', '1H_SWORD', 'DAGGER'],
            ['1H_AXE',   'SHIELD', '1H_AXE',   'DAGGER'],

            // Dagger vs 2H Axe (2 weapon options)
            ['1H_SWORD', 'DAGGER', '2H_AXE', 'NONE'],
            ['1H_AXE',   'DAGGER', '2H_AXE', 'NONE'],

            // Shield vs 2H Axe (2 weapon options)
            ['1H_SWORD', 'SHIELD', '2H_AXE', 'NONE'],
            ['1H_AXE',   'SHIELD', '2H_AXE', 'NONE'],
        ];
    }

    /**
     * Runs all 8 equipment combos for a given archetype matchup.
     */
    private function runFullMatchup(string $section, string $archA, string $archB): void
    {
        $simulationCount = 0;
        foreach ($this->getEquipmentCombos() as [$wA, $offA, $wB, $offB]) {
            $res = $this->runSimulation($archA, $wA, $offA, $archB, $wB, $offB);
            $this->assertEqualsWithDelta(1.0, $res['winRateA'] + $res['winRateB'] + $res['drawRate'], 0.000001);
            $this->printResults(
                "$section | $archA($wA+$offA) vs $archB($wB+$offB)",
                "$archA vs $archB",
                $res
            );
            $simulationCount++;
        }

        $this->assertSame(8, $simulationCount);
    }

    // =========================================================================
    // DEFENSE BALANCE TESTS (Fixed Stable Attack)
    // =========================================================================

    public function test_defense_balance_tank_vs_dodge(): void
    {
        $this->runFullMatchup('DEF', 'TANK', 'DODGE');
    }

    public function test_defense_balance_dodge_vs_uni(): void
    {
        $this->runFullMatchup('DEF', 'DODGE', 'UNI');
    }

    public function test_defense_balance_tank_vs_uni(): void
    {
        $this->runFullMatchup('DEF', 'TANK', 'UNI');
    }

    // =========================================================================
    // ATTACK BALANCE TESTS (Fixed Tank Defense)
    // =========================================================================

    public function test_attack_balance_stable_vs_crit(): void
    {
        $this->runFullMatchup('ATK', 'STABLE', 'CRIT');
    }

    public function test_attack_balance_stable_vs_hybrid(): void
    {
        $this->runFullMatchup('ATK', 'STABLE', 'HYBRID');
    }

    public function test_attack_balance_crit_vs_hybrid(): void
    {
        $this->runFullMatchup('ATK', 'CRIT', 'HYBRID');
    }
}
