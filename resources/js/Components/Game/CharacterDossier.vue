<script setup>
import CurrencyDisplay from '@/Components/CurrencyDisplay.vue';

defineProps({
    character: {
        type: Object,
        required: true,
    },
    fightState: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <div>
        <h3 class="text-lg font-bold mb-4 border-b pb-2">Your Character</h3>
        <div class="space-y-4">
            <div>
                <div class="flex justify-between items-center mb-1">
                    <span class="text-gray-500 text-sm">Name</span>
                    <CurrencyDisplay :copper="character.currency_copper || 0" />
                </div>
                <div class="font-semibold text-xl">{{ character.name }}</div>
            </div>
            <div class="bg-indigo-50 p-3 rounded">
                <div class="flex justify-between items-center mb-2">
                    <div>
                        <span class="font-medium text-indigo-800">Level {{ character.level ?? 1 }}</span>
                    </div>
                    <div class="text-indigo-600 text-xs font-semibold">
                        {{ character.experience ?? 0 }}
                        <span v-if="character.xp_next_level">/ {{ character.xp_next_level }}</span>
                        XP
                    </div>
                </div>
                <div v-if="character.xp_next_level" class="w-full bg-indigo-200 rounded-full h-1.5 mt-1 relative overflow-hidden">
                    <div
                        class="bg-indigo-600 h-1.5 rounded-full transition-all duration-500"
                        :style="{ width: Math.min(100, (character.experience / character.xp_next_level) * 100) + '%' }"
                    ></div>
                </div>
                <div v-if="character.sublevels_count" class="flex gap-1.5 mt-3 px-0.5">
                    <div
                        v-for="i in character.sublevels_count"
                        :key="i"
                        class="flex-1 h-1.5 rounded-full transition-all duration-500"
                        :class="i <= character.sublevel_index ? 'bg-indigo-500 shadow-[0_0_10px_rgba(99,102,241,0.5)]' : 'bg-indigo-100'"
                        :title="`Sublevel ${i} of ${character.sublevels_count}`"
                    ></div>
                </div>
            </div>
            <div class="flex justify-between items-center bg-gray-50 p-3 rounded">
                <span class="font-medium">Health</span>
                <span class="text-green-600 font-bold">{{ character.hp }} / {{ character.max_hp }}</span>
            </div>
            <div class="grid grid-cols-2 gap-4 text-sm bg-gray-50 p-3 rounded">
                <div>
                    <div class="text-gray-500 text-xs">Strength</div>
                    <div class="font-bold">{{ character.stats.strength }}</div>
                </div>
                <div>
                    <div class="text-gray-500 text-xs">Dexterity</div>
                    <div class="font-bold">{{ character.stats.dexterity }}</div>
                </div>
                <div>
                    <div class="text-gray-500 text-xs">Constitution</div>
                    <div class="font-bold">{{ character.stats.constitution }}</div>
                </div>
                <div>
                    <div class="text-gray-500 text-xs">Wit</div>
                    <div class="font-bold">{{ character.stats.wit }}</div>
                </div>
            </div>
            <div v-if="character.unallocated_stats > 0" class="bg-yellow-50 text-yellow-800 p-2 rounded text-center text-sm font-semibold border border-yellow-200">
                {{ character.unallocated_stats }} Unallocated Stat Points!
            </div>
            <div>
                <span class="text-gray-500 text-sm">Weapon</span>
                <div class="capitalize text-gray-700 font-medium">
                    {{ character.weapon ? (typeof character.weapon === 'string' ? character.weapon : character.weapon?.name) : 'Unarmed' }}
                </div>
            </div>
        </div>

        <!-- Battle Participants Status -->
        <div v-if="fightState" class="mt-6 border-t pt-4 text-sm">
            <h4 class="text-xs font-semibold uppercase text-gray-400 mb-4 tracking-wider">Battle Status</h4>
            <div
                v-for="p in fightState.participants"
                :key="p.character_id"
                class="mb-4 p-3 border rounded shadow-sm bg-gray-50"
                :class="{ 'ring-2 ring-red-400 bg-white': fightState.actions_submitted.includes(p.character_id) }"
            >
                <div class="flex justify-between items-center mb-1">
                    <span class="font-bold text-gray-800">
                        {{ p.name }}
                        <span
                            v-if="p.team"
                            class="ml-2 text-[10px] uppercase font-semibold"
                            :class="p.team === 'blue' ? 'text-blue-600' : 'text-red-600'"
                        >
                            {{ p.team }}
                        </span>
                    </span>
                    <span
                        v-if="fightState.actions_submitted.includes(p.character_id)"
                        class="text-[10px] bg-green-100 text-green-700 px-1.5 py-0.5 rounded font-black tracking-tighter"
                    >
                        READY
                    </span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden shadow-inner">
                    <div
                        class="bg-red-500 h-full transition-all duration-700 ease-out"
                        :style="`width: ${(p.hp / p.max_hp) * 100}%`"
                    ></div>
                </div>
                <div class="flex justify-between items-center mt-1.5">
                    <span class="text-[10px] text-gray-500 italic">{{ p.weapon || 'Unarmed' }}</span>
                    <span class="text-[10px] font-black text-gray-700">{{ p.hp }} / {{ p.max_hp }} HP</span>
                </div>
                <div
                    v-if="p.additional_armor && (p.additional_armor.head || p.additional_armor.chest || p.additional_armor.legs || p.additional_armor.left_arm || p.additional_armor.right_arm)"
                    class="text-[10px] text-gray-500 mt-1"
                >
                    Additional Armor:
                    H {{ p.additional_armor.head || 0 }}
                    C {{ p.additional_armor.chest || 0 }}
                    L {{ p.additional_armor.legs || 0 }}
                    LA {{ p.additional_armor.left_arm || 0 }}
                    RA {{ p.additional_armor.right_arm || 0 }}
                </div>
            </div>
        </div>
    </div>
</template>
