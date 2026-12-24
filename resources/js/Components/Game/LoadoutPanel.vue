<script setup>
defineProps({
    loadout: {
        type: Object,
        required: true,
    },
    loadoutForm: {
        type: Object,
        required: true,
    },
    loadoutErrors: {
        type: Object,
        default: () => ({}),
    },
    loadoutMessage: {
        type: String,
        default: '',
    },
    savingLoadout: {
        type: Boolean,
        default: false,
    },
    unallocatedStatsInForm: {
        type: Number,
        default: 0,
    },
    equipmentError: {
        type: String,
        default: '',
    },
    equipmentMessage: {
        type: String,
        default: '',
    },
    savingEquipment: {
        type: Boolean,
        default: false,
    },
    canEquipItem: {
        type: Function,
        required: true,
    },
});

const emit = defineEmits(['save-loadout', 'equip-item', 'unequip-item', 'update-stat']);

const sealSlots = ['seal_1', 'seal_2', 'seal_3', 'seal_4'];
const armorSlotLabels = {
    helmet: 'Helmet',
    chest: 'Chest',
    legs: 'Legs',
    gloves: 'Gloves',
};
const statFields = [
    { key: 'strength', label: 'Strength' },
    { key: 'dexterity', label: 'Dexterity' },
    { key: 'constitution', label: 'Constitution' },
    { key: 'wit', label: 'Wit' },
];

const onStatInput = (key, event) => {
    const val = Number(event.target.value);
    emit('update-stat', { key, value: Number.isNaN(val) ? 0 : val });
};
</script>

<template>
    <div class="space-y-5">
        <!-- Edit Stats -->
        <div class="bg-rpg-inset/70 border border-rpg-wood rounded-sm p-4">
            <div class="flex items-center justify-between mb-3">
                <h4 class="font-display text-xs tracking-widest uppercase text-rpg-gold">
                    Характеристики
                </h4>
                <span class="rpg-badge rpg-badge-wait">
                    {{ unallocatedStatsInForm }} pts left
                </span>
            </div>

            <div
                v-if="!loadout.can_edit"
                class="text-xs text-rpg-gold bg-rpg-gold/10 border border-rpg-gold-dim rounded-sm p-2.5 mb-3"
            >
                {{ loadout.blocked_reason || 'Loadout editing is unavailable right now.' }}
            </div>
            <div v-if="loadoutErrors.general" class="text-xs text-rpg-wax-red-bright mb-2">
                {{ loadoutErrors.general }}
            </div>
            <div v-if="loadoutMessage" class="text-xs text-[#7ed19a] mb-2">
                {{ loadoutMessage }}
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <div v-for="stat in statFields" :key="stat.key">
                    <label class="block text-[10px] uppercase tracking-wider text-rpg-muted mb-1">{{ stat.label }}</label>
                    <input
                        :value="loadoutForm[stat.key]"
                        @input="onStatInput(stat.key, $event)"
                        type="number"
                        class="w-full rounded-sm bg-rpg-card border border-rpg-wood text-rpg-text font-mono text-sm px-2.5 py-1.5 focus:border-rpg-gold focus:ring-rpg-gold/30"
                        :disabled="!loadout.can_edit || savingLoadout"
                    />
                    <div v-if="loadoutErrors[stat.key]" class="text-[10px] text-rpg-wax-red-bright mt-1">
                        {{ loadoutErrors[stat.key][0] }}
                    </div>
                </div>
            </div>

            <button
                @click="emit('save-loadout')"
                class="mt-3 rpg-btn w-full py-2 text-xs font-semibold uppercase tracking-wider"
                :disabled="!loadout.can_edit || savingLoadout || unallocatedStatsInForm < 0"
            >
                {{ savingLoadout ? 'Saving...' : (unallocatedStatsInForm < 0 ? 'Not enough stat points' : 'Save Loadout') }}
            </button>
        </div>

        <!-- 10 Equipment Slots -->
        <div>
            <h4 class="font-display text-xs tracking-widest uppercase text-rpg-gold mb-2.5">
                Снаряжение (10 слотов)
            </h4>

            <!-- Hands & Armor -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <!-- Main Hand -->
                <div class="bg-rpg-inset border border-rpg-wood p-3 rounded-sm flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider text-rpg-gold-dim">Main Hand</div>
                        <div class="text-xs font-semibold text-rpg-text truncate">
                            {{ loadout.equipment.main_hand ? loadout.equipment.main_hand.name : 'Empty' }}
                        </div>
                        <div v-if="loadout.equipment.main_hand" class="text-[10px] font-mono text-rpg-muted mt-0.5">
                            DMG {{ loadout.equipment.main_hand.min_damage }}-{{ loadout.equipment.main_hand.max_damage }}
                            <span v-if="loadout.equipment.main_hand.damage_type">· {{ loadout.equipment.main_hand.damage_type }}</span>
                        </div>
                    </div>
                    <button
                        v-if="loadout.equipment.main_hand"
                        @click="emit('unequip-item', 'main_hand')"
                        class="rpg-btn px-2.5 py-1 text-[10px] uppercase shrink-0"
                        :disabled="!loadout.can_edit || savingEquipment"
                    >
                        Unequip
                    </button>
                </div>

                <!-- Off Hand -->
                <div class="bg-rpg-inset border border-rpg-wood p-3 rounded-sm flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider text-rpg-gold-dim">Off Hand</div>
                        <div class="text-xs font-semibold text-rpg-text truncate">
                            {{ loadout.equipment.off_hand ? loadout.equipment.off_hand.name : 'Empty' }}
                        </div>
                        <div v-if="loadout.equipment.off_hand" class="text-[10px] font-mono text-rpg-muted mt-0.5">
                            <span v-if="loadout.equipment.off_hand.min_damage !== null && loadout.equipment.off_hand.max_damage !== null">
                                DMG {{ loadout.equipment.off_hand.min_damage }}-{{ loadout.equipment.off_hand.max_damage }}
                                <span v-if="loadout.equipment.off_hand.damage_type">· {{ loadout.equipment.off_hand.damage_type }}</span>
                            </span>
                            <span v-else-if="loadout.equipment.off_hand.ad_armor">
                                Armor {{ loadout.equipment.off_hand.ad_armor }}
                            </span>
                        </div>
                    </div>
                    <button
                        v-if="loadout.equipment.off_hand"
                        @click="emit('unequip-item', 'off_hand')"
                        class="rpg-btn px-2.5 py-1 text-[10px] uppercase shrink-0"
                        :disabled="!loadout.can_edit || savingEquipment"
                    >
                        Unequip
                    </button>
                </div>

                <!-- Armor Slots -->
                <div
                    v-for="(label, slot) in armorSlotLabels"
                    :key="slot"
                    class="bg-rpg-inset border border-rpg-wood p-3 rounded-sm flex items-center justify-between gap-2"
                >
                    <div class="min-w-0">
                        <div class="text-[10px] uppercase tracking-wider text-rpg-gold-dim">{{ label }}</div>
                        <div class="text-xs font-semibold text-rpg-text truncate">
                            {{ loadout.equipment[slot] ? loadout.equipment[slot].name : 'Empty' }}
                        </div>
                    </div>
                    <button
                        v-if="loadout.equipment[slot]"
                        @click="emit('unequip-item', slot)"
                        class="rpg-btn px-2.5 py-1 text-[10px] uppercase shrink-0"
                        :disabled="!loadout.can_edit || savingEquipment"
                    >
                        Unequip
                    </button>
                </div>
            </div>

            <!-- 4 Clan Seals -->
            <div class="mt-3">
                <div class="text-[10px] uppercase tracking-widest text-rpg-dim mb-2">Клановые печати</div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <div
                        v-for="slot in sealSlots"
                        :key="slot"
                        class="bg-rpg-inset border rounded-sm p-2.5 flex flex-col items-center justify-between text-center gap-1.5 min-h-[78px]"
                        :class="loadout.equipment[slot] ? 'border-rpg-gold-dim' : 'border-dashed border-rpg-wood'"
                    >
                        <div class="text-[9px] uppercase tracking-widest text-rpg-gold-dim">
                            {{ slot.replace('seal_', 'Seal ') }}
                        </div>
                        <div class="text-[11px] font-semibold text-rpg-text leading-tight">
                            {{ loadout.equipment[slot] ? loadout.equipment[slot].name : 'Empty' }}
                        </div>
                        <button
                            v-if="loadout.equipment[slot]"
                            @click="emit('unequip-item', slot)"
                            class="text-[10px] text-rpg-muted hover:text-rpg-wax-red-bright underline"
                            :disabled="!loadout.can_edit || savingEquipment"
                        >
                            Remove
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Backpack -->
        <div>
            <h4 class="font-display text-xs tracking-widest uppercase text-rpg-gold mb-2">
                Рюкзак
            </h4>
            <div v-if="equipmentError" class="text-xs text-rpg-wax-red-bright mb-2">
                {{ equipmentError }}
            </div>
            <div v-if="equipmentMessage" class="text-xs text-[#7ed19a] mb-2">
                {{ equipmentMessage }}
            </div>
            <div v-if="loadout.backpack.length === 0" class="text-xs text-rpg-muted bg-rpg-inset border border-dashed border-rpg-wood rounded-sm p-4 text-center italic">
                Backpack is empty.
            </div>
            <ul v-else class="space-y-1.5">
                <li
                    v-for="item in loadout.backpack"
                    :key="item.id"
                    class="flex items-center justify-between gap-3 p-3 bg-rpg-card border border-rpg-wood rounded-sm hover:border-rpg-gold-dim/70 transition-colors"
                >
                    <div class="min-w-0">
                        <div class="font-semibold text-xs text-rpg-text">
                            {{ item.name }}
                            <span v-if="item.quantity > 1" class="text-rpg-gold font-mono ml-1">x{{ item.quantity }}</span>
                        </div>
                        <div v-if="item.min_damage !== null || item.max_damage !== null" class="text-[10px] font-mono text-rpg-muted mt-0.5">
                            DMG {{ item.min_damage }}-{{ item.max_damage }}
                            <span v-if="item.damage_type">· {{ item.damage_type }}</span>
                        </div>
                        <div v-if="item.ad_armor" class="text-[10px] font-mono text-rpg-cobalt-bright">
                            Armor {{ item.ad_armor }}
                        </div>
                        <div class="text-[10px] font-mono text-rpg-dim mt-0.5">
                            <span v-if="item.required_level > 1" class="mr-1.5">LVL {{ item.required_level }}</span>
                            <span v-if="item.required_dexterity || item.required_constitution">
                                Req DEX {{ item.required_dexterity }} / CON {{ item.required_constitution }}
                            </span>
                            <span v-else>
                                Req STR {{ item.required_strength }} / WIT {{ item.required_wit }}
                            </span>
                        </div>
                    </div>
                    <button
                        @click="emit('equip-item', item)"
                        class="rpg-btn px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider shrink-0"
                        :disabled="!loadout.can_edit || savingEquipment || !canEquipItem(item)"
                    >
                        {{ savingEquipment ? '...' : 'Equip' }}
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
