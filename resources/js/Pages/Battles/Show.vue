<script setup>
import GameLayout from '@/Layouts/GameLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import { getFightState } from '@/api/gameApi';
import FightLog from '@/Components/Fight/FightLog.vue';

const props = defineProps({
    fightId: {
        type: Number,
        required: true
    }
});

const battle = ref(null);
const loading = ref(true);
const error = ref('');

const fetchBattle = async () => {
    loading.value = true;
    try {
        const data = await getFightState(props.fightId);
        battle.value = data;
    } catch (err) {
        error.value = 'Failed to load battle record. It may be restricted or deleted.';
        console.error(err);
    } finally {
        loading.value = false;
    }
};

onMounted(() => {
    fetchBattle();
});
</script>

<template>
    <Head :title="`Battle #${fightId} Log`" />

    <GameLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-display text-lg tracking-wider text-rpg-gold uppercase">
                    Battle Record #{{ fightId }}
                </h2>
                <Link
                    :href="route('fights.history')"
                    class="rpg-btn px-3 py-1.5 text-xs font-semibold uppercase tracking-wider"
                >
                    &larr; Back to History
                </Link>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div v-if="loading" class="rpg-panel p-10 text-center">
                    <div class="animate-spin rounded-full h-9 w-9 border-2 border-rpg-wood border-t-rpg-gold mx-auto"></div>
                    <p class="mt-4 text-xs font-mono uppercase tracking-wider text-rpg-muted">
                        Retrieving battle record...
                    </p>
                </div>

                <div v-else-if="error" class="rpg-panel border-rpg-wax-red-bright/60 bg-rpg-wax-red/10 p-5 text-[#f3a6a0]">
                    <p class="text-sm">{{ error }}</p>
                    <div class="mt-3">
                        <Link :href="route('fights.history')" class="text-xs font-semibold underline text-rpg-gold">
                            Return to History
                        </Link>
                    </div>
                </div>

                <template v-else-if="battle">
                    <!-- Battle Meta Info -->
                    <div class="rpg-panel overflow-hidden">
                        <div class="rpg-panel-head px-5 py-2.5 flex items-center justify-between">
                            <span>Сводка боя</span>
                            <span class="rpg-badge" :class="battle.status === 'finished' ? 'rpg-badge-ready' : 'rpg-badge-wait'">
                                {{ battle.status }}
                            </span>
                        </div>
                        <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <div class="text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim mb-1">
                                    Match Info
                                </div>
                                <p class="text-base font-semibold text-rpg-text capitalize">
                                    Status: {{ battle.status }}
                                </p>
                                <p class="text-xs font-mono text-rpg-muted mt-1">
                                    Total Rounds: {{ battle.round }}
                                </p>
                            </div>
                            <div>
                                <div class="text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim mb-2">
                                    Participants
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <div
                                        v-for="p in battle.participants"
                                        :key="p.character_id"
                                        class="flex items-center gap-2 bg-rpg-inset border border-rpg-wood border-l-2 px-3 py-1.5 rounded-sm text-xs"
                                        :class="p.team === 'blue' ? 'border-l-rpg-cobalt-bright' : 'border-l-rpg-wax-red-bright'"
                                    >
                                        <span class="font-mono text-[10px] uppercase text-rpg-muted">{{ p.team ?? '?' }}</span>
                                        <span class="text-rpg-text font-semibold">{{ p.name }}</span>
                                        <span class="font-mono text-[11px] text-rpg-muted">({{ p.hp }}/{{ p.max_hp }} HP)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Battle Rewards -->
                    <div v-if="battle.status === 'finished'" class="rpg-panel overflow-hidden">
                        <div class="rpg-panel-head px-5 py-2.5">
                            Battle Statistics &amp; Rewards
                        </div>
                        <div class="p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div
                                v-for="p in battle.participants"
                                :key="`reward-${p.character_id}`"
                                class="p-4 bg-rpg-card border border-rpg-wood rounded-sm flex flex-col justify-between"
                                :class="p.hp > 0 ? 'border-l-2 border-l-[#4b8a62]' : 'opacity-85'"
                            >
                                <div class="flex items-center justify-between mb-3">
                                    <span class="font-display text-sm text-rpg-text">{{ p.name }}</span>
                                    <span v-if="p.hp > 0" class="rpg-badge rpg-badge-ready">Winner</span>
                                    <span v-else class="rpg-badge text-rpg-muted">Defeated</span>
                                </div>

                                <div class="space-y-1.5 text-xs">
                                    <div class="flex justify-between items-center">
                                        <span class="text-rpg-muted">Experience</span>
                                        <span class="font-mono font-bold text-rpg-gold">+{{ battle.rewards?.[p.character_id]?.xp || 0 }} XP</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-rpg-muted">Copper</span>
                                        <span class="font-mono font-bold text-[#df9a6d]">+{{ battle.rewards?.[p.character_id]?.copper || 0 }} C</span>
                                    </div>
                                    <div class="border-t border-rpg-wood/70 my-1.5"></div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-rpg-muted">Damage Dealt</span>
                                        <span class="font-mono font-bold text-rpg-wax-red-bright">{{ battle.damage_summary?.[p.character_id]?.damage_dealt ?? 0 }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-rpg-muted">Damage Taken</span>
                                        <span class="font-mono font-bold text-rpg-cobalt-bright">{{ battle.damage_summary?.[p.character_id]?.damage_taken ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Combat Log Chronicle -->
                    <div class="rpg-panel overflow-hidden">
                        <div class="rpg-panel-head px-5 py-2.5">
                            Combat Log Feed
                        </div>
                        <div class="p-4">
                            <FightLog
                                :fight-id="fightId"
                                :fight-status="battle.status"
                                :fight-number="fightId"
                                :participants="battle.participants"
                                class="!h-auto max-h-[720px]"
                            />
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </GameLayout>
</template>
