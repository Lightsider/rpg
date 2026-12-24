<script setup>
import GameLayout from '@/Layouts/GameLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import { getRecentFights } from '@/api/gameApi';

const battles = ref([]);
const loading = ref(true);
const error = ref('');

const fetchBattles = async () => {
    loading.value = true;
    try {
        const data = await getRecentFights();
        battles.value = data;
    } catch (err) {
        error.value = 'Failed to load battle history.';
        console.error(err);
    } finally {
        loading.value = false;
    }
};

onMounted(() => {
    fetchBattles();
});

const getStatusClass = (status) => {
    switch (status) {
        case 'finished': return 'rpg-badge rpg-badge-ready';
        case 'active': return 'rpg-badge bg-rpg-cobalt/20 border-rpg-cobalt-bright/50 text-[#9ac2ec]';
        case 'waiting': return 'rpg-badge rpg-badge-wait';
        default: return 'rpg-badge text-rpg-muted';
    }
};

const formatDate = (dateStr) => {
    if (!dateStr) return 'N/A';
    try {
        return new Date(dateStr).toLocaleString();
    } catch (e) {
        return dateStr;
    }
};
</script>

<template>
    <Head title="Match History" />

    <GameLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg tracking-wider text-rpg-gold uppercase">
                    Last Fights
                </h2>
                <Link :href="route('game.index')" class="rpg-btn px-3 py-1.5 text-xs font-semibold uppercase tracking-wider">
                    &larr; To Lobby
                </Link>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rpg-panel overflow-hidden">
                    <div class="rpg-panel-head px-5 py-3 flex items-center justify-between">
                        <span>Архив сражений</span>
                        <span class="font-mono text-[11px] text-rpg-muted">{{ battles.length }} записей</span>
                    </div>

                    <div class="p-5">
                        <div v-if="loading" class="flex flex-col items-center justify-center py-12 gap-3">
                            <div class="animate-spin rounded-full h-8 w-8 border-2 border-rpg-wood border-t-rpg-gold"></div>
                            <p class="text-xs text-rpg-muted font-mono uppercase tracking-wider">Loading chronicle...</p>
                        </div>

                        <div v-else-if="error" class="bg-rpg-wax-red/15 border border-rpg-wax-red-bright/50 text-[#f3a6a0] p-4 rounded text-sm">
                            {{ error }}
                        </div>

                        <div v-else-if="battles.length === 0" class="rpg-parchment p-8 text-center text-base italic">
                            No recent battles found.
                        </div>

                        <div v-else class="overflow-x-auto rpg-scrollbar">
                            <table class="min-w-full border-collapse">
                                <thead>
                                    <tr class="border-b border-rpg-wood text-left">
                                        <th class="px-4 py-2.5 text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">ID</th>
                                        <th class="px-4 py-2.5 text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">Location</th>
                                        <th class="px-4 py-2.5 text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">Participants</th>
                                        <th class="px-4 py-2.5 text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">Result</th>
                                        <th class="px-4 py-2.5 text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">Status</th>
                                        <th class="px-4 py-2.5 text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">Date</th>
                                        <th class="px-4 py-2.5 text-right text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rpg-wood/60">
                                    <tr
                                        v-for="battle in battles"
                                        :key="battle.id"
                                        class="hover:bg-rpg-card/70 transition-colors"
                                    >
                                        <td class="px-4 py-3 whitespace-nowrap font-mono text-xs font-bold text-rpg-gold">
                                            #{{ battle.id }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-xs text-rpg-text">
                                            {{ battle.location_name }}
                                        </td>
                                        <td class="px-4 py-3 text-xs text-rpg-muted">
                                            <div class="flex flex-wrap gap-1.5">
                                                <span
                                                    v-for="name in battle.participants"
                                                    :key="name"
                                                    class="inline-flex items-center px-2 py-0.5 rounded-sm text-[11px] bg-rpg-inset border border-rpg-wood text-rpg-text"
                                                >
                                                    {{ name }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-xs">
                                            <span v-if="battle.winner_names.length" class="text-rpg-gold font-semibold">
                                                {{ battle.winner_names.join(', ') }} won
                                            </span>
                                            <span v-else-if="battle.status === 'finished'" class="italic text-rpg-muted">
                                                Draw/None
                                            </span>
                                            <span v-else class="text-rpg-dim">—</span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span :class="getStatusClass(battle.status)">
                                                {{ battle.status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-rpg-muted">
                                            {{ formatDate(battle.ended_at) }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            <Link
                                                :href="route('fights.show_history', battle.id)"
                                                class="rpg-btn inline-block px-3 py-1 text-[11px] font-semibold uppercase tracking-wider"
                                            >
                                                View Log
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </GameLayout>
</template>
