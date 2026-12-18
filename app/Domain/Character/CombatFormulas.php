<?php

declare(strict_types=1);

namespace App\Domain\Character;

use App\Domain\Armor\Armor;
use App\Domain\Armor\ArmorSubtype;
use App\Domain\Armor\Shield;
use App\Domain\Battle\TargetZone;
use App\Domain\Equipment\Equipment;
use App\Domain\Equipment\EquipmentSlot;
use App\Domain\Seal\Seal;
use App\Domain\Weapon\Weapon;

/**
 * Centralized combat/stat formulas for character-derived calculations.
 */
class CombatFormulas
{
    public const float DODGE_RATING_K = CombatRatingConfig::DEFAULT_DODGE_K;
    public const float CRIT_RATING_K = CombatRatingConfig::DEFAULT_CRIT_K;
    public const float PARRY_RATING_K = CombatRatingConfig::DEFAULT_PARRY_K;

    private const float DODGE_CHANCE_PER_AGILITY = 0.07;
    private const float CRIT_CHANCE_PER_WIT = 0.05;
    private const float CRIT_FLAT_BONUS_PER_WIT = 0.4;
    private const float STRENGTH_BONUS_MULTIPLIER = 0.42;

    /**
     * unused for now
    */
    private const float BASE_CRIT_MULTIPLIER = 1.5;
    private const float CRIT_MULTIPLIER_PER_WIT = 0.2;

    public static function dodgeChance(int $agility, int $level = 1): float
    {
        return $agility * (self::DODGE_CHANCE_PER_AGILITY / self::levelMultiplier($level));
    }

    public static function critChance(int $wit, int $level = 1): float
    {
        return $wit * (self::CRIT_CHANCE_PER_WIT / self::levelMultiplier($level));
    }

    public static function ratingK(float $baseK, int $level): float
    {
        return $baseK * self::levelMultiplier($level);
    }

    /** Convert a chance contribution into rating so same-tier sources retain their current chance. */
    public static function chanceToRating(float $chance, float $k): float
    {
        $chance = min(0.999999, max(0.0, $chance));
        return $chance === 0.0 ? 0.0 : ($chance * $k) / (1.0 - $chance);
    }

    public static function ratingToChance(float $rating, float $k): float
    {
        if ($rating <= 0.0) {
            return 0.0;
        }

        return $rating / ($rating + $k);
    }

    public static function dodgeRating(int $agility, int $level, ?float $baseK = null): float
    {
        $k = self::ratingK($baseK ?? self::DODGE_RATING_K, $level);
        return self::chanceToRating(self::dodgeChance($agility, $level), $k);
    }

    public static function armorDodgeRating(Equipment $equipment, int $level, ?TargetZone $zone, ?float $baseK = null): float
    {
        $baseK ??= self::DODGE_RATING_K;
        $rating = 0.0;
        $slots = [
            EquipmentSlot::HELMET,
            EquipmentSlot::CHEST,
            EquipmentSlot::LEGS,
            EquipmentSlot::GLOVES,
            EquipmentSlot::OFF_HAND,
        ];

        foreach ($slots as $slot) {
            $item = $equipment->getItem($slot);
            if (!$item instanceof Armor || $item->getDodgeBonus() <= 0.0) {
                continue;
            }

            $multiplier = $item instanceof Shield || $zone === null ? 1.0 : match ($zone) {
                TargetZone::HEAD => $item->getSubtype() === ArmorSubtype::HELMET ? 1.0 : 0.0,
                TargetZone::TORSO => $item->getSubtype() === ArmorSubtype::BODY ? 1.0 : 0.0,
                TargetZone::LEFT_ARM, TargetZone::RIGHT_ARM => in_array($item->getSubtype(), [ArmorSubtype::BODY, ArmorSubtype::GLOVES], true) ? 0.5 : 0.0,
                TargetZone::LEGS => $item->getSubtype() === ArmorSubtype::BOOTS ? 1.0 : 0.0,
                default => 0.0,
            };

            $itemChance = ($item->getDodgeBonus() / 100) * $multiplier;
            $itemK = self::ratingK($baseK, $item->getRequiredLevel());
            $rating += self::chanceToRating($itemChance, $itemK);
        }

        return $rating;
    }

    public static function critRating(int $wit, int $level, Equipment $equipment, ?float $baseK = null, ?Weapon $attackingWeapon = null): float
    {
        $baseK ??= self::CRIT_RATING_K;
        $k = self::ratingK($baseK, $level);
        $isDaggerAttack = $attackingWeapon instanceof \App\Domain\Weapon\Dagger;
        $rating = $isDaggerAttack ? 0.0 : self::chanceToRating(self::critChance($wit, $level), $k);

        foreach ($equipment->getAllEquipped() as $item) {
            if ($item instanceof \App\Domain\Weapon\Dagger && !$isDaggerAttack) {
                continue;
            }
            if ($isDaggerAttack && $item !== $attackingWeapon) {
                continue;
            }
            $chanceBonus = match (true) {
                $item instanceof Weapon, $item instanceof Seal => $item->getCritChanceBonus() / 100,
                default => 0.0,
            };

            if ($chanceBonus <= 0.0) {
                continue;
            }

            $itemK = self::ratingK($baseK, $item->getRequiredLevel());
            $rating += self::chanceToRating($chanceBonus, $itemK);
        }

        return $rating;
    }

    private static function levelMultiplier(int $level): float
    {
        return 1.0 + (max(1, $level) - 1) * 0.5;
    }

    public static function critFlatBonus(int $wit): float
    {
        return $wit * self::CRIT_FLAT_BONUS_PER_WIT;
    }

    public static function strengthBonus(int $strength): float
    {
        return $strength * self::STRENGTH_BONUS_MULTIPLIER;
    }

    /**
     * unused for now
    */
    public static function critMultiplier(int $wit): float
    {
        return self::BASE_CRIT_MULTIPLIER + ($wit * self::CRIT_MULTIPLIER_PER_WIT);
    }
}
