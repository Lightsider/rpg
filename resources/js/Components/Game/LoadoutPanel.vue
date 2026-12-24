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
    <div class="mt-6 border-t pt-4">
        <h4 class="text-sm font-semibold uppercase text-gray-500 mb-2 flex justify-between items-center">
            Edit Loadout
            <span class="text-xs bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded-full border border-indigo-200">
                {{ unallocatedStatsInForm }} points available
            </span>
        </h4>
        <div v-if="!loadout.can_edit" class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded p-3 mb-3">
            {{ loadout.blocked_reason || 'Loadout editing is unavailable right now.' }}
        </div>
        <div v-if="loadoutErrors.general" class="text-sm text-red-600 mb-2">
            {{ loadoutErrors.general }}
        </div>
        <div v-if="loadoutMessage" class="text-sm text-green-600 mb-2">
            {{ loadoutMessage }}
        </div>
        <div class="space-y-3">
            <div v-for="stat in statFields" :key="stat.key">
                <label class="block text-xs font-semibold text-gray-600 mb-1">{{ stat.label }}</label>
                <input
                    :value="loadoutForm[stat.key]"
                    @input="onStatInput(stat.key, $event)"
                    type="number"
                    class="w-full rounded border-gray-300 text-sm"
                    :disabled="!loadout.can_edit || savingLoadout"
                />
                <div v-if="loadoutErrors[stat.key]" class="text-xs text-red-600 mt-1">
                    {{ loadoutErrors[stat.key][0] }}
                </div>
            </div>
            <button
                @click="emit('save-loadout')"
                class="w-full bg-gray-900 hover:bg-gray-800 text-white py-2 rounded text-sm font-semibold disabled:opacity-60"
                :disabled="!loadout.can_edit || savingLoadout || unallocatedStatsInForm < 0"
            >
                {{ savingLoadout ? 'Saving...' : (unallocatedStatsInForm < 0 ? 'Not enough stat points' : 'Save Loadout') }}
            </button>
        </div>

        <div class="mt-5 border-t pt-4">
            <h4 class="text-xs font-semibold uppercase text-gray-500 mb-2">Equipment</h4>
            <div class="grid grid-cols-2 gap-2">
                <div class="bg-gray-50 p-3 rounded flex items-center justify-between">
                    <div>
                        <div class="text-[10px] uppercase text-gray-400">Main Hand</div>
                        <div class="font-medium text-gray-800">
                            {{ loadout.equipment.main_hand ? loadout.equipment.main_hand.name : 'Empty' }}
                        </div>
                        <div v-if="loadout.equipment.main_hand" class="text-[10px] text-gray-500 mt-1">
                            DMG {{ loadout.equipment.main_hand.min_damage }}-{{ loadout.equipment.main_hand.max_damage }}
                            <span v-if="loadout.equipment.main_hand.damage_type">· {{ loadout.equipment.main_hand.damage_type }}</span>
                        </div>
                    </div>
                    <button
                        v-if="loadout.equipment.main_hand"
                        @click="emit('unequip-item', 'main_hand')"
                        class="text-xs bg-gray-800 text-white px-3 py-1.5 rounded disabled:opacity-60"
                        :disabled="!loadout.can_edit || savingEquipment"
                    >
                        {{ savingEquipment ? 'Working...' : 'Unequip' }}
                    </button>
                </div>
                <div class="bg-gray-50 p-3 rounded flex items-center justify-between">
                    <div>
                        <div class="text-[10px] uppercase text-gray-400">Off Hand</div>
                        <div class="font-medium text-gray-800">
                            {{ loadout.equipment.off_hand ? loadout.equipment.off_hand.name : 'Empty' }}
                        </div>
                        <div v-if="loadout.equipment.off_hand" class="text-[10px] text-gray-500 mt-1">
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
                        class="text-xs bg-gray-800 text-white px-3 py-1.5 rounded disabled:opacity-60"
                        :disabled="!loadout.can_edit || savingEquipment"
                    >
                        {{ savingEquipment ? 'Working...' : 'Unequip' }}
                    </button>
                </div>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <div v-for="slot in sealSlots" :key="slot" class="bg-gray-50 p-3 rounded flex items-center justify-between">
                    <div>
                        <div class="text-[10px] uppercase text-gray-400">{{ slot.replace('seal_', 'Seal ') }}</div>
                        <div class="font-medium text-gray-800">
                            {{ loadout.equipment[slot] ? loadout.equipment[slot].name : 'Empty' }}
                        </div>
                    </div>
                    <button
                        v-if="loadout.equipment[slot]"
                        @click="emit('unequip-item', slot)"
                        class="text-xs bg-gray-800 text-white px-3 py-1.5 rounded disabled:opacity-60"
                        :disabled="!loadout.can_edit || savingEquipment"
                    >
                        {{ savingEquipment ? 'Working...' : 'Unequip' }}
                    </button>
                </div>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <div v-for="(label, slot) in armorSlotLabels" :key="slot" class="bg-gray-50 p-3 rounded flex items-center justify-between">
                    <div>
                        <div class="text-[10px] uppercase text-gray-400">{{ label }}</div>
                        <div class="font-medium text-gray-800">
                            {{ loadout.equipment[slot] ? loadout.equipment[slot].name : 'Empty' }}
                        </div>
                    </div>
                    <button
                        v-if="loadout.equipment[slot]"
                        @click="emit('unequip-item', slot)"
                        class="text-xs bg-gray-800 text-white px-3 py-1.5 rounded disabled:opacity-60"
                        :disabled="!loadout.can_edit || savingEquipment"
                    >
                        {{ savingEquipment ? 'Working...' : 'Unequip' }}
                    </button>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <h4 class="text-xs font-semibold uppercase text-gray-500 mb-2">Backpack</h4>
            <div v-if="equipmentError" class="text-sm text-red-600 mb-2">
                {{ equipmentError }}
            </div>
            <div v-if="equipmentMessage" class="text-sm text-green-600 mb-2">
                {{ equipmentMessage }}
            </div>
            <div v-if="loadout.backpack.length === 0" class="text-xs text-gray-500 bg-gray-50 border border-dashed rounded p-3">
                Backpack is empty.
            </div>
            <ul v-else class="space-y-2">
                <li v-for="item in loadout.backpack" :key="item.id" class="flex items-center justify-between p-3 border rounded bg-white">
                    <div>
                        <div class="font-medium text-sm">
                            {{ item.name }}
                            <span v-if="item.quantity > 1" class="text-xs text-gray-500">x{{ item.quantity }}</span>
                        </div>
                        <div class="text-[10px] text-gray-500">
                            DMG {{ item.min_damage }}-{{ item.max_damage }}
                            <span v-if="item.damage_type">· {{ item.damage_type }}</span>
                        </div>
                        <div v-if="item.ad_armor" class="text-[10px] text-gray-500">
                            Armor {{ item.ad_armor }}
                        </div>
                        <div class="text-[10px] text-gray-400">
                            <span v-if="item.required_level > 1" class="mr-1">LVL {{ item.required_level }}</span>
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
                        class="text-xs bg-gray-900 text-white px-3 py-1.5 rounded disabled:opacity-60"
                        :disabled="!loadout.can_edit || savingEquipment || !canEquipItem(item)"
                    >
                        {{ savingEquipment ? 'Working...' : 'Equip' }}
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
