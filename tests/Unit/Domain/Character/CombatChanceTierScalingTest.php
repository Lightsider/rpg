<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Character;

use App\Domain\Armor\Armor;
use App\Domain\Armor\ArmorSubtype;
use App\Domain\Battle\BlockPenetration\BlockPenetrationConfig;
use App\Domain\Battle\BlockPenetration\BlockPenetrationService;
use App\Domain\Battle\MaxDamage\MaxDamageConfig;
use App\Domain\Battle\MaxDamage\MaxDamageService;
use App\Domain\Battle\TargetZone;
use App\Domain\Character\Character;
use App\Domain\Character\CombatFormulas;
use App\Domain\Character\CombatRatingConfig;
use App\Domain\Equipment\Equipment;
use App\Domain\Equipment\EquipmentSlot;
use App\Domain\Seal\Seal;
use App\Domain\Weapon\DamageType;
use App\Domain\Weapon\Dagger;
use App\Domain\Weapon\Weapon;
use PHPUnit\Framework\TestCase;

class CombatChanceTierScalingTest extends TestCase
{
    public function test_dodge_and_crit_base_chances_are_stable_for_equivalent_level_scaled_stats(): void
    {
        $levelOneEquipment = $this->chanceEquipment(level: 1);
        $levelTwoEquipment = $this->chanceEquipment(level: 2);
        $levelOne = $this->character(1, 1, $levelOneEquipment, agility: 4, wit: 4);
        $levelTwo = $this->character(2, 2, $levelTwoEquipment, agility: 6, wit: 6);
        $ratingConfig = new CombatRatingConfig();

        self::assertEqualsWithDelta(
            $levelOne->calculateDodgeChance(TargetZone::HEAD, $ratingConfig),
            $levelTwo->calculateDodgeChance(TargetZone::HEAD, $ratingConfig),
            0.000001,
        );
        self::assertEqualsWithDelta(
            $levelOne->calculateCritChance($ratingConfig),
            $levelTwo->calculateCritChance($ratingConfig),
            0.000001,
        );
    }

    public function test_parry_base_chance_is_stable_with_integer_tier_rounding(): void
    {
        $levelOne = $this->character(1, 1, $this->equipmentWithDagger(1, 7));
        $levelTwo = $this->character(2, 2, $this->equipmentWithDagger(2, 11));
        $ratingConfig = new CombatRatingConfig();

        self::assertEqualsWithDelta(
            $levelOne->calculateParryChance($ratingConfig),
            $levelTwo->calculateParryChance($ratingConfig),
            0.003,
        );
    }

    public function test_block_penetration_base_chance_is_stable_when_effective_rating_scales_with_level(): void
    {
        $service = new BlockPenetrationService(new BlockPenetrationConfig(k: 120, debug: true));
        $levelOneAttacker = $this->character(1, 1, $this->equipmentWithWeapon(1, blockBreakRating: 120));
        $levelOneDefender = $this->character(2, 1, new Equipment());
        $levelTwoAttacker = $this->character(3, 2, $this->equipmentWithWeapon(2, blockBreakRating: 180));
        $levelTwoDefender = $this->character(4, 2, new Equipment());

        $levelOneChance = $service->checkBlockBreak($levelOneAttacker, $levelOneDefender, 10)->baseChance;
        $levelTwoChance = $service->checkBlockBreak($levelTwoAttacker, $levelTwoDefender, 10)->baseChance;

        self::assertNotNull($levelOneChance);
        self::assertNotNull($levelTwoChance);
        self::assertEqualsWithDelta($levelOneChance, $levelTwoChance, 0.000001);
    }

    public function test_max_damage_base_chance_is_stable_with_tier_scaled_rating(): void
    {
        $service = new MaxDamageService(new MaxDamageConfig(k: 300, debug: true));
        $levelOne = $this->character(1, 1, $this->equipmentWithWeapon(1, maxDamageRating: 75));
        $levelTwo = $this->character(2, 2, $this->equipmentWithWeapon(2, maxDamageRating: 113));

        $levelOneChance = $service->checkMaxDamage($levelOne)->baseChance;
        $levelTwoChance = $service->checkMaxDamage($levelTwo)->baseChance;

        self::assertNotNull($levelOneChance);
        self::assertNotNull($levelTwoChance);
        self::assertEqualsWithDelta($levelOneChance, $levelTwoChance, 0.001);
    }

    public function test_dagger_crit_chance_is_independent_from_character_and_main_hand_bonuses(): void
    {
        $equipment = $this->chanceEquipment(level: 1);
        $dagger = new Dagger(99, 'Crit dagger', 3.5, 4.5, critChanceBonus: 10.0);
        $equipment->setItem(EquipmentSlot::OFF_HAND, $dagger);
        $fighter = $this->character(1, 1, $equipment, wit: 4);
        $ratingConfig = new CombatRatingConfig();
        $mainHand = $equipment->getItem(EquipmentSlot::MAIN_HAND);

        self::assertEqualsWithDelta(
            CombatFormulas::ratingToChance(
                CombatFormulas::critRating(4, 1, $this->chanceEquipment(level: 1), CombatFormulas::CRIT_RATING_K, $mainHand),
                CombatFormulas::CRIT_RATING_K,
            ),
            $fighter->calculateCritChance($ratingConfig, $mainHand),
            0.000001,
        );
        self::assertEqualsWithDelta(0.10, $fighter->calculateCritChance($ratingConfig, $dagger), 0.000001);
    }

    public function test_dagger_crit_prng_streak_is_independent_from_main_hand_streak(): void
    {
        $fighter = $this->character(1, 1, $this->equipmentWithDagger(1, 5));
        $dagger = $fighter->getEquipment()->getItem(EquipmentSlot::OFF_HAND);
        $mainHand = $fighter->getWeaponForCombat();

        $fighter->recordCritFailure($mainHand);
        self::assertSame(1, $fighter->getCritFailStreak($mainHand));
        self::assertSame(0, $fighter->getCritFailStreak($dagger));

        $fighter->recordCritFailure($dagger);
        $fighter->recordCritFailure($dagger);
        self::assertSame(1, $fighter->getCritFailStreak($mainHand));
        self::assertSame(2, $fighter->getCritFailStreak($dagger));

        $fighter->recordCritSuccess($mainHand);
        self::assertSame(0, $fighter->getCritFailStreak($mainHand));
        self::assertSame(2, $fighter->getCritFailStreak($dagger));
    }

    private function chanceEquipment(int $level): Equipment
    {
        $equipment = $this->equipmentWithWeapon($level, critChanceBonus: 5.0);
        $equipment->setItem(
            EquipmentSlot::HELMET,
            new Armor($level, 'Tier helmet', 0, 12, ArmorSubtype::HELMET, requiredLevel: $level),
        );
        $equipment->setItem(
            EquipmentSlot::SEAL_1,
            new Seal($level + 10, 'Tier seal', 0, 0, critChanceBonus: 0.7, requiredLevel: $level),
        );

        return $equipment;
    }

    private function equipmentWithWeapon(
        int $level,
        int $blockBreakRating = 0,
        int $maxDamageRating = 0,
        float $critChanceBonus = 0.0,
    ): Equipment {
        $equipment = new Equipment();
        $equipment->setItem(
            EquipmentSlot::MAIN_HAND,
            new Weapon(
                id: $level,
                name: 'Tier weapon',
                minDamage: 10,
                maxDamage: 10,
                damageType: DamageType::SLASHING,
                blockBreakRating: $blockBreakRating,
                maxDamageRating: $maxDamageRating,
                critChanceBonus: $critChanceBonus,
                requiredLevel: $level,
            ),
        );

        return $equipment;
    }

    private function equipmentWithDagger(int $level, int $parryRating): Equipment
    {
        $equipment = new Equipment();
        $equipment->setItem(
            EquipmentSlot::OFF_HAND,
            new Dagger($level, 'Tier dagger', 1, 1, parryRating: $parryRating, requiredLevel: $level),
        );

        return $equipment;
    }

    private function character(
        int $id,
        int $level,
        Equipment $equipment,
        int $agility = 0,
        int $wit = 0,
    ): Character {
        return new Character(
            id: $id,
            userId: $id,
            name: "Test $id",
            strength: 0,
            agility: $agility,
            constitution: 0,
            wit: $wit,
            maxHp: 100,
            currentHp: 100,
            equipment: $equipment,
            level: $level,
        );
    }
}
