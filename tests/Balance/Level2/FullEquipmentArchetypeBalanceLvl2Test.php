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
    private const float LEVEL_2_SCALE = 1.25;
    public const float LEVEL_2_SHIELD_HP_MULTIPLIER = 0.05;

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
            'STABLE', 'TANK' => ['str' => 10, 'agi' => 0, 'con' => 10, 'wit' => 0],
            'CRIT' => ['str' => 5, 'agi' => 0, 'con' => 10, 'wit' => 5],
            'DODGE' => ['str' => 10, 'agi' => 5, 'con' => 5, 'wit' => 0],
            'HYBRID' => ['str' => 8, 'agi' => 0, 'con' => 10, 'wit' => 3],
            'UNI' => ['str' => 10, 'agi' => 3, 'con' => 8, 'wit' => 0],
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
        $min = 11.25;
        $max = 13.75;
        if ($isDagger) {
            $min = 5.625;
            $max = 6.875;
        } elseif ($is2H) {
            $min = 14.625;
            $max = 17.875;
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
                minDamage: 0.90,
                maxDamage: 1.03,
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
        $min = 8.75;
        $max = 11.25;
        $flat = 12.5;
        if ($isDagger) {
            $min = 4.375;
            $max = 5.625;
            $flat = 6.25;
        } elseif ($is2H) {
            $min = 11.375;
            $max = 14.625;
            $flat = 16.25;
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
            critChanceBonus: 10.0,
            isTwoHanded: $is2H,
            requiredLevel: 2
        );

        $seals = [];
        for ($i = 0; $i < 4; $i++) {
            $seals[] = new Seal(
                id: rand(10000, 90000),
                name: "Crit Seal II",
                minDamage: 0.625,
                maxDamage: 0.8125,
                flatCritBonus: 1.0,
                critChanceBonus: 1.6,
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
        $min = 10.625;
        $max = 13.125;
        $flat = 5.9375;
        if ($isDagger) {
            $min = 5.3125;
            $max = 6.5625;
            $flat = 2.8125;
        } elseif ($is2H) {
            $min = 13.8125;
            $max = 17.0625;
            $flat = 7.1875;
        }
        if (!$isDagger) {
            $min *= 1.05;
            $max = min($max * 1.05, $is2H ? 17.8625 : 13.7375);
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
            critChanceBonus: $isDagger ? 3.0 : 4.25,
            maxDamageRating: ($isSword || $is2H) ? 113 : 0,
            isTwoHanded: $is2H,
            requiredLevel: 2
        );

        $seals = [];
        for ($i = 0; $i < 4; $i++) {
            $seals[] = new Seal(
                id: rand(10000, 90000),
                name: "Hybrid Seal II",
                minDamage: 0.74871875,
                maxDamage: 0.8063125,
                flatCritBonus: 0.53125,
                critChanceBonus: 0.675,
                archetype: WeaponArchetype::HYBRID,
                requiredStrength: 9,
                requiredLevel: 2
            );
        }
        return ['weapon' => $weapon, 'seals' => $seals];
    }

    private function createDagger(string $archetype): Dagger
    {
        [$flatCritBonus, $critChanceBonus] = match ($archetype) {
            'CRIT' => [6.56, 5.5 * 1.21],
            'HYBRID' => [2.8125, 3.3 * 1.21],
            default => [0.0, 0.0],
        };

        return new Dagger(
            id: rand(1000, 9000),
            name: 'Dagger II',
            minDamage: 3.85 * 1.21 * self::LEVEL_2_SCALE,
            maxDamage: 4.95 * 1.21 * self::LEVEL_2_SCALE,
            blockBreakRating: 30,
            parryRating: 8,
            flatCritBonus: $flatCritBonus,
            critChanceBonus: $critChanceBonus,
            requiredLevel: 2,
        );
    }

    private function createTankDefense(string $offhandBase, string $attackArchetype): array
    {
        $armor = [
            new Armor(rand(100, 900), 'Tank Helm II', 5.5, 0.0, ArmorSubtype::HELMET, 0, 0, 0, 10, requiredLevel: 2),
            new Armor(rand(100, 900), 'Tank Chest II', 5.5, 0.0, ArmorSubtype::BODY, 0, 0, 0, 10, requiredLevel: 2),
            new Armor(rand(100, 900), 'Tank Legs II', 5.5, 0.0, ArmorSubtype::BOOTS, 0, 0, 0, 10, requiredLevel: 2),
            new Armor(rand(100, 900), 'Tank Arms II', 5.5, 0.0, ArmorSubtype::GLOVES, 0, 0, 0, 10, requiredLevel: 2),
        ];
        $offhand = null;
        if ($offhandBase === 'DAGGER')
            $offhand = $this->createDagger($attackArchetype);
        elseif ($offhandBase === 'SHIELD')
            $offhand = $this->createTestShield('Tank Shield II', 60, 2.0, 0.0);

        return ['armor' => $armor, 'offhand' => $offhand];
    }

    private function createDodgeDefense(string $offhandBase, string $attackArchetype): array
    {
        $armor = [
            new Armor(rand(100, 900), 'Dodge Helm II', 0.0, 15.0, ArmorSubtype::HELMET, 0, 0, 5, 5, requiredLevel: 2),
            new Armor(rand(100, 900), 'Dodge Chest II', 0.0, 15.0, ArmorSubtype::BODY, 0, 0, 5, 5, requiredLevel: 2),
            new Armor(rand(100, 900), 'Dodge Legs II', 0.0, 15.0, ArmorSubtype::BOOTS, 0, 0, 5, 5, requiredLevel: 2),
            new Armor(rand(100, 900), 'Dodge Arms II', 0.0, 15.0, ArmorSubtype::GLOVES, 0, 0, 5, 5, requiredLevel: 2),
        ];
        $offhand = null;
        if ($offhandBase === 'DAGGER')
            $offhand = $this->createDagger($attackArchetype);
        elseif ($offhandBase === 'SHIELD')
            $offhand = $this->createTestShield('Dodge Shield II', 60, 0.0, 6.25);

        return ['armor' => $armor, 'offhand' => $offhand];
    }

    private function createUniDefense(string $offhandBase, string $attackArchetype): array
    {
        $armor = [
            new Armor(rand(100, 900), 'Uni Helm II', 3.8, 2.8025, ArmorSubtype::HELMET, 0, 0, 2, 8, requiredLevel: 2),
            new Armor(rand(100, 900), 'Uni Chest II', 3.8, 2.8025, ArmorSubtype::BODY, 0, 0, 2, 8, requiredLevel: 2),
            new Armor(rand(100, 900), 'Uni Legs II', 3.8, 2.8025, ArmorSubtype::BOOTS, 0, 0, 2, 8, requiredLevel: 2),
            new Armor(rand(100, 900), 'Uni Arms II', 3.8, 2.8025, ArmorSubtype::GLOVES, 0, 0, 2, 8, requiredLevel: 2),
        ];
        $offhand = null;
        if ($offhandBase === 'DAGGER')
            $offhand = $this->createDagger($attackArchetype);
        elseif ($offhandBase === 'SHIELD')
            $offhand = $this->createTestShield('Uni Shield II', 60, 0.890625, 1.78125);

        return ['armor' => $armor, 'offhand' => $offhand];
    }

    private function createTestShield(string $name, int $blockResistRating, float $adArmor, float $dodgeBonus): Shield
    {
        return new class($name, $blockResistRating, $adArmor, $dodgeBonus) extends Shield {
            public function __construct(string $name, int $blockResistRating, float $adArmor, float $dodgeBonus)
            {
                parent::__construct(
                    id: rand(1000, 9000),
                    name: $name,
                    blockResistRating: $blockResistRating,
                    pierceDamageReduction: 0.0,
                    adArmor: $adArmor,
                    dodgeBonus: $dodgeBonus,
                    requiredLevel: 2,
                );
            }

            public function getMaxHpMultiplier(): float
            {
                return FullEquipmentArchetypeBalanceLvl2Test::LEVEL_2_SHIELD_HP_MULTIPLIER;
            }
        };
    }

    // =========================================================================
    // Fighter Builder
    // =========================================================================

    private function getCombinedStats(string $attackArchetype, string $defenseArchetype): array
    {
        $attackStats = $this->getStats($attackArchetype);
        $defenseStats = $this->getStats($defenseArchetype);
        return ['str' => $attackStats['str'], 'wit' => $attackStats['wit'], 'agi' => $defenseStats['agi'], 'con' => $defenseStats['con']];
    }

    private function createFighter(string $name, int $id, string $archetype, string $weaponBase, string $offhandBase, ?string $defenseArchetype = null): Character
    {
        $defenseArchetype ??= $archetype;
        $stats = $archetype === $defenseArchetype ? $this->getStats($archetype) : $this->getCombinedStats($archetype, $defenseArchetype);

        $attackGear = match ($archetype) {
            'STABLE', 'TANK', 'DODGE', 'UNI' => $this->createStableGear($weaponBase),
            'CRIT' => $this->createCritGear($weaponBase),
            'HYBRID' => $this->createHybridGear($weaponBase),
        };

        $defenseGear = match ($defenseArchetype) {
            'TANK', 'STABLE', 'CRIT', 'HYBRID' => $this->createTankDefense($offhandBase, $archetype),
            'DODGE' => $this->createDodgeDefense($offhandBase, $archetype),
            'UNI' => $this->createUniDefense($offhandBase, $archetype),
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

        $maxHp = (int) ceil((55 * self::LEVEL_2_SCALE) + ($stats['con'] * 8.5));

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

    private function runSimulation(string $archA, string $wA, string $offA, string $archB, string $wB, string $offB, ?string $defenseA = null, ?string $defenseB = null): array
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
        $defenseA ??= $archA;
        $defenseB ??= $archB;
        $seed = (int) hexdec(substr(hash('sha256', implode(':', [$archA, $wA, $offA, $defenseA, $archB, $wB, $offB, $defenseB])), 0, 7));
        mt_srand($seed);

        for ($i = 0; $i < self::BATTLES_PER_TEST; $i++) {
            $aActsFirst = $i % 2 === 0;
            $charA = $this->createFighter('A', $aActsFirst ? 1 : 2, $archA, $wA, $offA, $defenseA);
            $charB = $this->createFighter('B', $aActsFirst ? 2 : 1, $archB, $wB, $offB, $defenseB);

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

    public function test_cross_archetype_attack_vs_defense_matrix(): void
    {
        $attacks = ['STABLE', 'CRIT', 'HYBRID'];
        $defenses = ['TANK', 'DODGE', 'UNI'];
        $labels = ['STABLE' => 'ST', 'CRIT' => 'CR', 'HYBRID' => 'HY', 'TANK' => 'TK', 'DODGE' => 'DG', 'UNI' => 'UN'];
        $builds = [];
        foreach ($attacks as $attack) foreach ($defenses as $defense) {
            $builds[] = ['attack' => $attack, 'defense' => $defense, 'id' => $labels[$attack].'/'.$labels[$defense]];
        }

        $combos = $this->getEquipmentCombos();
        $matrix = [];
        foreach ($builds as $i => $a) foreach (array_slice($builds, $i + 1) as $b) {
            $winsA = $winsB = $draws = $rounds = 0.0;
            foreach ($combos as [$wa, $oa, $wb, $ob]) {
                $forward = $this->runSimulation($a['attack'], $wa, $oa, $b['attack'], $wb, $ob, $a['defense'], $b['defense']);
                $reverse = $this->runSimulation($b['attack'], $wb, $ob, $a['attack'], $wa, $oa, $b['defense'], $a['defense']);
                $winsA += $forward['winRateA'] + $reverse['winRateB'];
                $winsB += $forward['winRateB'] + $reverse['winRateA'];
                $draws += $forward['drawRate'] + $reverse['drawRate'];
                $rounds += $forward['avgRounds'] + $reverse['avgRounds'];
            }
            $denominator = count($combos) * 2;
            $matrix[$a['id']][$b['id']] = [$winsA / $denominator, $draws / $denominator];
            $matrix[$b['id']][$a['id']] = [$winsB / $denominator, $draws / $denominator];
            $this->assertEqualsWithDelta(1.0, ($winsA + $winsB + $draws) / $denominator, 0.000001);
        }

        fwrite(STDOUT, "\n=== FULL BUILD MATRIX LEVEL 2: ATTACK/DEFENSE PAIRS ===\n");
        fwrite(STDOUT, "Each cell = row build wins / draws; 8 gear matchups mirrored, 100 fights each.\n");
        fwrite(STDOUT, str_pad('BUILD', 8));
        foreach ($builds as $build) fwrite(STDOUT, str_pad($build['id'], 11));
        fwrite(STDOUT, "\n");
        foreach ($builds as $row) {
            fwrite(STDOUT, str_pad($row['id'], 8));
            foreach ($builds as $column) {
                if ($row['id'] === $column['id']) { fwrite(STDOUT, str_pad('--', 11)); continue; }
                [$winRate, $drawRate] = $matrix[$row['id']][$column['id']];
                fwrite(STDOUT, str_pad(sprintf('%2.0f/%2.0f', $winRate * 100, $drawRate * 100), 11));
            }
            fwrite(STDOUT, "\n");
        }
        fwrite(STDOUT, "=== END FULL BUILD MATRIX LEVEL 2 ===\n\n");
        $this->assertCount(8, $combos);
        $this->assertCount(9, $builds);
    }
}
