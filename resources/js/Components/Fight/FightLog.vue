<script setup>
import { ref, onMounted, watch } from 'vue';
import { getFightLogs } from '@/api/gameApi';

const props = defineProps({
    fightId: {
        type: Number,
        required: true
    },
    fightStatus: {
        type: String,
        required: false,
        default: null
    },
    fightNumber: {
        type: Number,
        required: false,
        default: null
    },
    participants: {
        type: Array,
        required: false,
        default: () => []
    }
});

const logs = ref([]);
const loading = ref(true);
const error = ref('');

const normalizeEvent = (event) => {
    if (event.type === 'attack') return event;
    if (event.type === 'hit') return { ...event, type: 'attack', outcome: 'hit' };
    if (event.type === 'crit') return { ...event, type: 'attack', outcome: 'hit', is_crit: true };
    if (event.type === 'max_damage') return { ...event, type: 'attack', outcome: 'hit', is_max: true };
    if (event.type === 'block') return { ...event, type: 'attack', outcome: 'block' };
    if (event.type === 'block_break') return { ...event, type: 'attack', outcome: 'block_break' };
    if (event.type === 'dodge') return { ...event, type: 'attack', outcome: 'dodge' };
    return event;
};

const dedupeEvents = (events) => {
    const seen = new Set();
    return events.filter((event) => {
        const key = [
            event.type,
            event.actor_id,
            event.target_id,
            event.zone,
            event.damage,
            event.outcome,
            event.is_crit ? 1 : 0,
            event.is_max ? 1 : 0,
            event.weapon_name,
            event.damage_type,
            event.occurred_at,
        ].join('|');
        if (seen.has(key)) return false;
        seen.add(key);
        return true;
    });
};

const normalizeRound = (round) => {
    const normalized = round.events.map(normalizeEvent);
    return { ...round, events: dedupeEvents(normalized) };
};

const fetchLogs = async () => {
    if (!props.fightId) return;
    loading.value = true;
    try {
        const data = await getFightLogs(props.fightId);
        logs.value = data.map(normalizeRound);
    } catch (e) {
        error.value = 'Failed to load combat logs.';
        console.error(e);
    } finally {
        loading.value = false;
    }
};

watch(() => props.fightId, (newId) => {
    if (newId) fetchLogs();
});

onMounted(() => {
    fetchLogs();
});

defineExpose({
    refresh: fetchLogs,
    pushRound: (round, events) => {
        const mappedEvents = events.map(e => ({
            ...e,
            actor_id: e.actorId || e.actor_id,
            target_id: e.targetId || e.target_id,
        }));
        const normalizedEvents = dedupeEvents(mappedEvents.map(normalizeEvent));

        const existing = logs.value.find(r => r.round === round);
        if (existing) {
            existing.events = normalizedEvents;
        } else {
            logs.value.push({ round, events: normalizedEvents });
            logs.value.sort((a, b) => a.round - b.round);
        }
    }
});

const getZoneDisplay = (zone) => {
    if (!zone) return '';
    return zone.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase());
};

const getActionIcon = (type) => {
    switch (type) {
        case 'attack': return '⚔';
        case 'hit': return '✦';
        case 'crit': return '✹';
        case 'max_damage': return '⚡';
        case 'dodge': return '↻';
        case 'block': return '🛡';
        case 'block_break': return '✕';
        case 'move': return '➜';
        case 'death': return '†';
        case 'skip': return '—';
        case 'victory': return '♛';
        default: return '•';
    }
};

const getNameById = (id) => {
    if (!id) return 'Unknown';
    const found = props.participants.find(p => p.character_id == id);
    return found?.name || `Player ${id}`;
};

const getAttackOutcome = (event) => {
    if (event.outcome) return event.outcome;
    if (event.type === 'block_break') return 'block_break';
    if (event.type === 'block') return 'block';
    if (event.type === 'dodge') return 'dodge';
    return 'hit';
};
</script>

<template>
    <div class="rpg-parchment rpg-scrollbar p-4 h-96 overflow-y-auto">
        <h3 class="font-display text-sm tracking-[0.08em] uppercase text-rpg-ink pb-2 mb-3 sticky -top-4 pt-3 bg-[#e6dac0] border-b border-rpg-ink/25 flex items-center justify-between">
            <span>Хроника боя</span>
            <span v-if="fightNumber" class="font-mono text-xs font-medium text-rpg-ink/70 normal-case">Fight #{{ fightNumber }}</span>
        </h3>

        <div v-if="loading && fightStatus !== 'waiting'" class="text-sm text-rpg-ink/70 italic py-4">
            Loading chronicle...
        </div>
        <div v-else-if="fightStatus === 'waiting'" class="text-base text-rpg-ink/70 italic text-center py-8">
            Battle not started yet. Waiting for an opponent.
        </div>
        <div v-else-if="error" class="text-sm text-[#7f1d1d] font-semibold py-2">
            {{ error }}
        </div>
        <div v-else-if="logs.length === 0" class="text-base text-rpg-ink/70 italic text-center py-8">
            No combat events yet. The battle has just begun!
        </div>

        <div v-else class="space-y-5">
            <div v-for="roundGroup in logs" :key="roundGroup.round">
                <div class="font-display text-[11px] font-bold text-rpg-ink/70 uppercase tracking-[0.12em] mb-1.5 flex items-center gap-2">
                    <span>Round {{ roundGroup.round }}</span>
                    <span class="flex-1 border-b border-rpg-ink/20"></span>
                </div>

                <ul>
                    <li
                        v-for="event in roundGroup.events"
                        :key="event.occurred_at + '-' + event.actor_id + '-' + event.type"
                        class="text-[15px] leading-snug py-2 px-1.5 border-b border-dashed border-rpg-ink/25 last:border-b-0 flex items-start gap-2.5"
                        :class="{
                            'bg-[#962f28]/10': event.type === 'attack' && event.is_crit && getAttackOutcome(event) !== 'block' && getAttackOutcome(event) !== 'dodge',
                            'bg-[#3c638c]/10': event.type === 'attack' && getAttackOutcome(event) === 'block',
                            'bg-[#b45309]/10': event.type === 'attack' && getAttackOutcome(event) === 'block_break',
                            'bg-[#4b8a62]/15': event.type === 'victory',
                        }"
                    >
                        <span
                            class="font-mono text-sm leading-5 w-4 text-center shrink-0 font-bold"
                            :class="{
                                'text-[#8c2720]': event.type === 'attack' && (getAttackOutcome(event) === 'hit' || event.is_crit),
                                'text-[#2c4f73]': event.type === 'attack' && (getAttackOutcome(event) === 'block' || getAttackOutcome(event) === 'dodge'),
                                'text-[#9a3412]': event.type === 'attack' && getAttackOutcome(event) === 'block_break',
                                'text-rpg-ink/70': event.type === 'move' || event.type === 'skip',
                                'text-[#2b613f]': event.type === 'victory',
                            }"
                            :title="event.type"
                        >{{ getActionIcon(event.type) }}</span>

                        <div class="flex-1">
                            <span v-if="event.type === 'attack'">
                                <strong class="font-semibold text-rpg-ink">{{ getNameById(event.actor_id) }}</strong>
                                <span v-if="getAttackOutcome(event) === 'dodge'">
                                    <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 mx-1 rounded-sm bg-[#3c638c] text-[#f5efe2]">MISSED</span>
                                    <strong class="font-semibold text-rpg-ink">{{ getNameById(event.target_id) }}</strong>.
                                </span>
                                <span v-else-if="getAttackOutcome(event) === 'block'">
                                    hit <strong class="font-semibold text-rpg-ink">{{ getNameById(event.target_id) }}</strong>
                                    <span v-if="event.weapon_name"> with <em class="text-rpg-ink/85">{{ event.weapon_name }}</em></span>
                                    <span v-if="event.damage_type" class="text-xs text-rpg-ink/65"> ({{ event.damage_type }})</span>
                                    in the {{ getZoneDisplay(event.zone) }} —
                                    <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 rounded-sm bg-[#3c638c] text-[#f5efe2]">BLOCKED</span>.
                                </span>
                                <span v-else-if="getAttackOutcome(event) === 'block_break'">
                                    <span class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 mx-1 rounded-sm bg-[#9a3412] text-[#f5efe2]">BLOCK BREAK</span>
                                    of <strong class="font-semibold text-rpg-ink">{{ getNameById(event.target_id) }}</strong>
                                    <span v-if="event.weapon_name"> with <em class="text-rpg-ink/85">{{ event.weapon_name }}</em></span>
                                    <span v-if="event.damage_type" class="text-xs text-rpg-ink/65"> ({{ event.damage_type }})</span>
                                    in the {{ getZoneDisplay(event.zone) }} for
                                    <strong class="text-[#8c2720] font-semibold">{{ event.damage }}</strong> damage.
                                </span>
                                <span v-else>
                                    hit <strong class="font-semibold text-rpg-ink">{{ getNameById(event.target_id) }}</strong>
                                    <span v-if="event.weapon_name"> with <em class="text-rpg-ink/85">{{ event.weapon_name }}</em></span>
                                    <span v-if="event.damage_type" class="text-xs text-rpg-ink/65"> ({{ event.damage_type }})</span>
                                    in the {{ getZoneDisplay(event.zone) }} for
                                    <strong class="text-[#8c2720] font-semibold">{{ event.damage }}</strong> damage.
                                </span>
                                <span
                                    v-if="event.is_max && getAttackOutcome(event) !== 'block' && getAttackOutcome(event) !== 'dodge' && getAttackOutcome(event) !== 'parry'"
                                    class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 ml-1.5 rounded-sm bg-[#7c6032] text-[#f5efe2]"
                                >MAX</span>
                                <span
                                    v-if="event.is_crit && getAttackOutcome(event) !== 'block' && getAttackOutcome(event) !== 'dodge' && getAttackOutcome(event) !== 'parry'"
                                    class="font-mono text-[10px] font-bold uppercase px-1.5 py-0.5 ml-1.5 rounded-sm bg-[#962f28] text-[#fff]"
                                >CRIT</span>
                            </span>
                            <span v-else-if="event.type === 'move'">
                                <strong class="font-semibold text-rpg-ink">{{ getNameById(event.actor_id) }}</strong> shifted position.
                            </span>
                            <span v-else-if="event.type === 'death'" class="text-[#7f1d1d]">
                                <strong class="font-semibold">{{ getNameById(event.actor_id) }}</strong> has fallen in battle!
                            </span>
                            <span v-else-if="event.type === 'skip'" class="italic text-rpg-ink/75">
                                <strong class="font-semibold text-rpg-ink">{{ getNameById(event.actor_id) }}</strong> skipped the turn and auto-blocked.
                            </span>
                            <span v-else-if="event.type === 'victory'" class="text-[#235435] font-semibold">
                                {{ getNameById(event.actor_id) }} wins the battle!
                            </span>
                            <span v-else class="text-rpg-ink/65">Unknown event type: {{ event.type }}</span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>
