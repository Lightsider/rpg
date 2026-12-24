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
    <div class="space-y-4">
        <!-- Fighter Identity -->
        <div class="flex items-center gap-3 pb-3 border-b border-rpg-wood">
            <div class="w-14 h-14 bg-rpg-inset border border-rpg-gold-dim rounded flex items-center justify-center shrink-0">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                    <path d="M7 13C7 7.5 11 4 16 4C21 4 25 7.5 25 13V24L20 27H12L7 24V13Z" fill="#29231d" stroke="#cca054" stroke-width="1.5" />
                    <path d="M9 14H23V16.5H17.5V23.5H14.5V16.5H9V14Z" fill="#161310" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <div class="font-display text-base font-bold text-rpg-text truncate">{{ character.name }}</div>
                <div class="text-[11px] text-rpg-muted font-mono mt-0.5">
                    LVL {{ character.level ?? 1 }}
                    <span v-if="character.weapon">
                        • {{ typeof character.weapon === 'string' ? character.weapon : character.weapon?.name }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Currency -->
        <div class="flex items-center justify-between">
            <span class="text-[10px] uppercase tracking-widest text-rpg-dim font-semibold">Purse</span>
            <CurrencyDisplay :copper="character.currency_copper || 0" />
        </div>

        <!-- HP Bar -->
        <div>
            <div class="flex justify-between items-center text-[11px] font-mono mb-1">
                <span class="text-rpg-muted">Health</span>
                <span class="text-[#e07a72] font-bold">{{ character.hp }} / {{ character.max_hp }}</span>
            </div>
            <div class="h-2.5 bg-rpg-inset border border-rpg-wood rounded-sm overflow-hidden">
                <div
                    class="h-full transition-all duration-500"
                    style="background: linear-gradient(90deg, #6e201b, #c9574f);"
                    :style="{ width: Math.min(100, Math.max(0, (character.hp / (character.max_hp || 1)) * 100)) + '%' }"
                ></div>
            </div>
        </div>

        <!-- XP & Sublevel Rivets -->
        <div>
            <div class="flex justify-between items-center text-[11px] font-mono mb-1">
                <span class="text-rpg-gold-dim">Experience</span>
                <span class="text-rpg-gold font-semibold">
                    {{ character.experience ?? 0 }}
                    <span v-if="character.xp_next_level" class="text-rpg-muted">/ {{ character.xp_next_level }}</span>
                    XP
                </span>
            </div>
            <div v-if="character.xp_next_level" class="h-2 bg-rpg-inset border border-rpg-wood rounded-sm overflow-hidden">
                <div
                    class="h-full transition-all duration-500"
                    style="background: linear-gradient(90deg, #7c6032, #cca054);"
                    :style="{ width: Math.min(100, (character.experience / character.xp_next_level) * 100) + '%' }"
                ></div>
            </div>
            <div v-if="character.sublevels_count" class="flex gap-1.5 mt-2" title="Sublevels">
                <div
                    v-for="i in character.sublevels_count"
                    :key="i"
                    class="flex-1 h-1.5 rounded-[1px] border transition-all duration-500"
                    :class="i <= character.sublevel_index
                        ? 'bg-rpg-gold border-rpg-gold shadow-[0_0_6px_rgba(204,160,84,0.45)]'
                        : 'bg-rpg-inset border-rpg-wood'"
                    :title="`Sublevel ${i} of ${character.sublevels_count}`"
                ></div>
            </div>
        </div>

        <!-- 2x2 Stats Grid -->
        <div class="grid grid-cols-2 gap-1.5">
            <div class="bg-rpg-inset border border-rpg-wood px-2.5 py-2 rounded-sm flex items-center justify-between">
                <span class="text-[10px] uppercase tracking-wider text-rpg-muted">STR</span>
                <span class="font-mono text-sm font-bold text-rpg-text">{{ character.stats.strength }}</span>
            </div>
            <div class="bg-rpg-inset border border-rpg-wood px-2.5 py-2 rounded-sm flex items-center justify-between">
                <span class="text-[10px] uppercase tracking-wider text-rpg-muted">DEX</span>
                <span class="font-mono text-sm font-bold text-rpg-text">{{ character.stats.dexterity }}</span>
            </div>
            <div class="bg-rpg-inset border border-rpg-wood px-2.5 py-2 rounded-sm flex items-center justify-between">
                <span class="text-[10px] uppercase tracking-wider text-rpg-muted">CON</span>
                <span class="font-mono text-sm font-bold text-rpg-text">{{ character.stats.constitution }}</span>
            </div>
            <div class="bg-rpg-inset border border-rpg-wood px-2.5 py-2 rounded-sm flex items-center justify-between">
                <span class="text-[10px] uppercase tracking-wider text-rpg-muted">WIT</span>
                <span class="font-mono text-sm font-bold text-rpg-text">{{ character.stats.wit }}</span>
            </div>
        </div>

        <div
            v-if="character.unallocated_stats > 0"
            class="bg-rpg-gold/10 border border-rpg-gold/40 text-rpg-gold px-3 py-1.5 rounded-sm text-center text-xs font-semibold font-mono"
        >
            +{{ character.unallocated_stats }} unallocated points
        </div>

        <!-- Battle Participants Roster -->
        <div v-if="fightState" class="pt-3 border-t border-rpg-wood space-y-2.5">
            <div class="text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">
                Участники боя #{{ fightState.id }}
            </div>
            <div
                v-for="p in fightState.participants"
                :key="p.character_id"
                class="p-2.5 bg-rpg-card border border-rpg-wood border-l-2 rounded-sm"
                :class="[
                    p.team === 'blue' ? 'border-l-rpg-cobalt-bright' : 'border-l-rpg-wax-red-bright',
                    fightState.actions_submitted.includes(p.character_id) ? 'ring-1 ring-[#4b8a62]/60' : '',
                ]"
            >
                <div class="flex justify-between items-center mb-1.5 gap-2">
                    <span class="text-xs font-semibold text-rpg-text truncate">
                        {{ p.name }}
                        <span
                            v-if="p.team"
                            class="ml-1 font-mono text-[9px] uppercase"
                            :class="p.team === 'blue' ? 'text-rpg-cobalt-bright' : 'text-rpg-wax-red-bright'"
                        >
                            {{ p.team }}
                        </span>
                    </span>
                    <span
                        v-if="fightState.actions_submitted.includes(p.character_id)"
                        class="rpg-badge rpg-badge-ready shrink-0"
                    >
                        READY
                    </span>
                </div>
                <div class="h-1.5 bg-rpg-inset border border-rpg-wood rounded-sm overflow-hidden">
                    <div
                        class="h-full transition-all duration-700 ease-out"
                        style="background: linear-gradient(90deg, #6e201b, #c9574f);"
                        :style="{ width: `${Math.max(0, (p.hp / (p.max_hp || 1)) * 100)}%` }"
                    ></div>
                </div>
                <div class="flex justify-between items-center mt-1 text-[10px] font-mono">
                    <span class="text-rpg-muted truncate italic font-sans">{{ p.weapon || 'Unarmed' }}</span>
                    <span class="text-rpg-text font-semibold shrink-0 ml-2">{{ p.hp }}/{{ p.max_hp }}</span>
                </div>
                <div
                    v-if="p.additional_armor && (p.additional_armor.head || p.additional_armor.chest || p.additional_armor.legs || p.additional_armor.left_arm || p.additional_armor.right_arm)"
                    class="text-[9px] font-mono text-rpg-muted mt-1"
                >
                    ARM H{{ p.additional_armor.head || 0 }} C{{ p.additional_armor.chest || 0 }} L{{ p.additional_armor.legs || 0 }} LA{{ p.additional_armor.left_arm || 0 }} RA{{ p.additional_armor.right_arm || 0 }}
                </div>
            </div>
        </div>
    </div>
</template>
