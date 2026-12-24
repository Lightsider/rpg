<script setup>
import { computed } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    battle: {
        type: Object,
        required: true,
    },
    myCharacterId: {
        type: Number,
        required: true,
    },
});

const emit = defineEmits(['close', 'closeAndReturn']);

const myReward = computed(() => {
    return props.battle?.rewards?.[props.myCharacterId] || { xp: 0, copper: 0, items: [] };
});

const myTeam = computed(() => {
    const me = props.battle?.participants?.find(p => p.character_id === props.myCharacterId);
    return me?.team || null;
});

const isVictory = computed(() => {
    if (!props.battle?.winning_team) return false;
    return props.battle.winning_team === myTeam.value;
});
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/80 backdrop-blur-sm"></div>

        <div
            class="relative w-full max-w-md rpg-panel overflow-hidden shadow-[0_20px_60px_rgba(0,0,0,0.75)]"
            :class="isVictory ? 'border-rpg-gold' : 'border-rpg-wax-red-bright/70'"
        >
            <!-- Header -->
            <div
                class="px-6 py-7 text-center border-b border-rpg-wood"
                :style="isVictory
                    ? 'background: linear-gradient(180deg, rgba(204,160,84,0.22) 0%, #211c17 100%);'
                    : 'background: linear-gradient(180deg, rgba(150,47,40,0.28) 0%, #211c17 100%);'"
            >
                <div class="font-mono text-[10px] uppercase tracking-[0.2em] text-rpg-muted mb-2">
                    Battle #{{ battle.id }} Concluded
                </div>
                <h2
                    class="font-display text-3xl font-bold uppercase tracking-widest"
                    :class="isVictory ? 'text-rpg-gold' : 'text-rpg-wax-red-bright'"
                >
                    {{ isVictory ? 'Victory' : 'Defeat' }}
                </h2>
            </div>

            <!-- Parchment Rewards Body -->
            <div class="p-6 space-y-5">
                <div class="rpg-parchment p-4">
                    <div class="font-display text-[11px] font-bold uppercase tracking-widest text-rpg-ink/70 pb-2 mb-3 border-b border-rpg-ink/20 text-center">
                        Награды гильдии
                    </div>
                    <div class="grid grid-cols-2 gap-4 text-center">
                        <div>
                            <div class="text-xs uppercase tracking-wider text-rpg-ink/70">Experience</div>
                            <div class="font-mono text-2xl font-bold text-[#7c6032]">+{{ myReward.xp }}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase tracking-wider text-rpg-ink/70">Copper</div>
                            <div class="font-mono text-2xl font-bold text-[#8c4f2b]">+{{ myReward.copper }}</div>
                        </div>
                    </div>

                    <div v-if="myReward.items?.length" class="mt-4 pt-3 border-t border-dashed border-rpg-ink/25">
                        <div class="text-[10px] uppercase tracking-wider text-rpg-ink/70 mb-2 text-center">Items Discovered</div>
                        <div class="flex flex-wrap justify-center gap-1.5">
                            <span
                                v-for="itemId in myReward.items"
                                :key="itemId"
                                class="font-mono text-[11px] px-2.5 py-1 bg-[#2a2118]/10 border border-[#2a2118]/25 rounded-sm text-rpg-ink font-semibold"
                            >
                                Item #{{ itemId }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-2.5">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="rpg-wax-btn w-full py-2.5 text-xs font-semibold uppercase"
                    >
                        Review Chronicle Logs
                    </button>
                    <button
                        type="button"
                        @click="emit('closeAndReturn')"
                        class="rpg-btn w-full py-2 text-xs font-semibold uppercase tracking-wider"
                    >
                        Return to Lobby
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
