<script setup>
import { ref, computed } from 'vue';
import TargetZoneMannequin from '@/Components/Fight/TargetZoneMannequin.vue';

const props = defineProps({
    apAvailable: {
        type: Number,
        default: 3,
    },
    maxAttacks: {
        type: Number,
        default: 2,
    },
    hasShield: {
        type: Boolean,
        default: false,
    },
    hasDagger: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['submitActions']);

const queue = ref([]);

const MAX_ATTACKS = computed(() => props.maxAttacks);

const availableZones = [
    { value: 'head', label: 'Head' },
    { value: 'torso', label: 'Torso' },
    { value: 'left_arm', label: 'Left Arm' },
    { value: 'right_arm', label: 'Right Arm' },
    { value: 'legs', label: 'Legs' },
];

const actionType = ref('attack');
const targetZone = ref('torso');

const availableActionOptions = computed(() => {
    const options = [
        { value: 'attack', label: 'Attack (Main)' },
        { value: 'block', label: 'Block' },
    ];
    if (props.hasDagger) {
        options.push({ value: 'attack_offhand', label: 'Attack (Dagger)' });
    }
    return options;
});

const currentOffhandInQueue = computed(() => queue.value.filter(a => a.type === 'attack_offhand').length);
const currentGeneralInQueue = computed(() => queue.value.filter(a => a.type !== 'attack_offhand').length);
const currentAttacksInQueue = computed(() => queue.value.filter(a => a.type === 'attack').length);

const canAddAttack = computed(() => currentAttacksInQueue.value < 2 && currentGeneralInQueue.value < 3 && queue.value.length < props.apAvailable);
const canAddOffhand = computed(() => props.hasDagger && currentOffhandInQueue.value < 1 && queue.value.length < props.apAvailable);
const canAddBlock = computed(() => {
    const limit = 3 + (props.hasShield ? 1 : 0);
    return currentGeneralInQueue.value < limit && queue.value.length < props.apAvailable;
});

const addActionToQueue = () => {
    if (queue.value.length >= props.apAvailable) return;

    if (actionType.value === 'attack' && !canAddAttack.value) {
        alert(currentAttacksInQueue.value >= 2
            ? 'Maximum 2 main-hand attacks allowed per round.'
            : 'No General AP left for main attack.');
        return;
    }
    if (actionType.value === 'attack_offhand' && !canAddOffhand.value) {
        alert('Maximum 1 off-hand dagger attack allowed.');
        return;
    }
    if (actionType.value === 'block' && !canAddBlock.value) {
        alert('No AP left for more blocks.');
        return;
    }

    queue.value.push({
        id: Date.now() + Math.random(),
        type: actionType.value,
        zone: targetZone.value,
    });
};

const randomZone = () => availableZones[Math.floor(Math.random() * availableZones.length)].value;

const fillRandomQueue = (attackCountTarget) => {
    if (props.apAvailable <= 0) return;
    const nextQueue = [];

    if (props.hasDagger) {
        nextQueue.push({
            id: Date.now() + Math.random(),
            type: 'attack_offhand',
            zone: randomZone(),
        });
    }

    const mainAttacksToFill = Math.min(
        attackCountTarget - (props.hasDagger ? 1 : 0),
        2,
        3 - nextQueue.length,
        props.apAvailable - nextQueue.length
    );
    for (let i = 0; i < mainAttacksToFill; i++) {
        if (nextQueue.length >= props.apAvailable) break;
        nextQueue.push({
            id: Date.now() + Math.random(),
            type: 'attack',
            zone: randomZone(),
        });
    }

    const totalLimit = 3 + (props.hasShield ? 1 : 0) + (props.hasDagger ? 1 : 0);
    const actionsLimit = Math.min(totalLimit, props.apAvailable);
    const availableBlockZones = availableZones.map(z => z.value);
    while (nextQueue.length < actionsLimit && availableBlockZones.length > 0) {
        const index = Math.floor(Math.random() * availableBlockZones.length);
        const zone = availableBlockZones.splice(index, 1)[0];
        nextQueue.push({
            id: Date.now() + Math.random(),
            type: 'block',
            zone,
        });
    }

    queue.value = nextQueue;
};

const randomAttackPattern = () => fillRandomQueue(MAX_ATTACKS.value);
const randomDefensePattern = () => fillRandomQueue(1);
const removeAction = (index) => queue.value.splice(index, 1);
const clearQueue = () => { queue.value = []; };

const submitQueue = () => {
    if (queue.value.length === 0) {
        if (!confirm('Submit an empty round (do nothing)?')) {
            return;
        }
    }
    emit('submitActions', queue.value.map(a => ({ type: a.type, zone: a.zone })));
};

defineExpose({
    clearQueue,
});
</script>

<template>
    <div class="bg-rpg-inset border border-rpg-wood rounded-sm p-3.5 space-y-3">
        <!-- Header & AP Pips -->
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-rpg-wood">
            <h3 class="font-display text-xs tracking-widest uppercase text-rpg-gold">
                Очередь ОД (AP)
            </h3>
            <div class="flex items-center gap-2">
                <div class="flex items-center gap-1">
                    <div
                        v-for="i in apAvailable"
                        :key="i"
                        class="w-6 h-2.5 rounded-[2px] border transition-colors"
                        :class="[
                            i <= queue.length
                                ? 'bg-rpg-gold border-rpg-gold shadow-[0_0_6px_rgba(204,160,84,0.45)]'
                                : (i > 3 && props.hasShield
                                    ? 'bg-rpg-card border-rpg-cobalt-bright/60'
                                    : 'bg-rpg-card border-rpg-wood'),
                        ]"
                    ></div>
                </div>
                <span class="font-mono text-[11px] text-rpg-muted">
                    {{ apAvailable - queue.length }} / {{ apAvailable }}
                </span>
            </div>
        </div>

        <!-- Split: SVG Mannequin + Action Controls -->
        <div
            class="grid grid-cols-1 sm:grid-cols-[170px_1fr] gap-3"
            :class="{ 'opacity-50 pointer-events-none': disabled }"
        >
            <!-- Left: 5-zone anatomical silhouette -->
            <div class="bg-rpg-umber border border-rpg-wood rounded-sm p-2.5 flex flex-col items-center justify-between">
                <div class="text-[10px] font-display uppercase tracking-widest text-rpg-gold-dim">
                    Зона: {{ targetZone.replace('_', ' ') }}
                </div>
                <TargetZoneMannequin
                    v-model="targetZone"
                    mode="single"
                    :tone="actionType === 'block' ? 'block' : 'attack'"
                />
            </div>

            <!-- Right: Action Selector, Quick Patterns & Queue -->
            <div class="flex flex-col justify-between gap-3">
                <div class="space-y-2.5">
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="opt in availableActionOptions"
                            :key="opt.value"
                            type="button"
                            class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider rounded-sm border transition-colors"
                            :class="actionType === opt.value
                                ? (opt.value === 'block'
                                    ? 'bg-rpg-cobalt border-rpg-cobalt-bright text-white'
                                    : 'bg-rpg-wax-red border-rpg-wax-red-bright text-white')
                                : 'bg-rpg-card border-rpg-wood text-rpg-muted hover:text-rpg-text'"
                            @click="actionType = opt.value"
                        >
                            {{ opt.label }}
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="addActionToQueue"
                        :disabled="queue.length >= apAvailable"
                        class="rpg-btn w-full py-2 text-xs font-semibold uppercase tracking-wider"
                    >
                        + Add {{ actionType === 'block' ? 'Block' : 'Attack' }} → {{ targetZone.replace('_', ' ') }}
                    </button>

                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="randomAttackPattern"
                            :disabled="disabled"
                            class="px-2.5 py-1.5 text-[11px] font-semibold rounded-sm border border-rpg-wax-red-bright/50 bg-rpg-wax-red/15 text-[#f0a29c] hover:bg-rpg-wax-red/25 transition-colors disabled:opacity-50"
                        >
                            Auto Atk ({{ props.hasDagger ? '3' : '2' }})
                        </button>
                        <button
                            type="button"
                            @click="randomDefensePattern"
                            :disabled="disabled"
                            class="px-2.5 py-1.5 text-[11px] font-semibold rounded-sm border border-rpg-cobalt-bright/50 bg-rpg-cobalt/15 text-[#9ac2ec] hover:bg-rpg-cobalt/25 transition-colors disabled:opacity-50"
                        >
                            Auto Def (Full AP)
                        </button>
                    </div>
                </div>

                <!-- Queued Chips -->
                <div class="bg-rpg-umber border border-rpg-wood rounded-sm p-2.5 min-h-[58px]">
                    <div v-if="queue.length === 0" class="text-[11px] text-rpg-dim italic text-center py-2">
                        Очередь пуста. Выберите зону на манекене и добавьте действие.
                    </div>
                    <div v-else class="flex flex-wrap gap-1.5">
                        <span
                            v-for="(action, index) in queue"
                            :key="action.id"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm border text-[11px] bg-rpg-card"
                            :class="{
                                'border-rpg-wax-red-bright/60 text-[#f3b5b0]': action.type === 'attack',
                                'border-rpg-gold-dim text-rpg-gold': action.type === 'attack_offhand',
                                'border-rpg-cobalt-bright/60 text-[#a8cbee]': action.type === 'block',
                            }"
                        >
                            <span class="font-mono text-[10px] text-rpg-dim">{{ index + 1 }}.</span>
                            <span class="font-semibold capitalize">
                                {{ action.type === 'attack_offhand' ? 'Dagger' : action.type }}
                            </span>
                            <span class="text-rpg-muted">→ {{ action.zone.replace('_', ' ') }}</span>
                            <button
                                type="button"
                                class="ml-0.5 text-rpg-muted hover:text-white font-bold"
                                :disabled="disabled"
                                @click="removeAction(index)"
                            >
                                ×
                            </button>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Submit -->
        <div class="flex gap-2.5 pt-2 border-t border-rpg-wood">
            <button
                type="button"
                @click="clearQueue"
                :disabled="queue.length === 0 || disabled"
                class="rpg-btn px-4 py-2 text-xs font-semibold uppercase tracking-wider"
            >
                Сброс
            </button>
            <button
                type="button"
                @click="submitQueue"
                :disabled="disabled"
                class="rpg-wax-btn flex-1 py-2 text-xs font-semibold uppercase"
            >
                Зафиксировать ход
            </button>
        </div>
    </div>
</template>
