<script setup>
defineProps({
    gameState: {
        type: Object,
        required: true,
    },
    locations: {
        type: Array,
        default: () => [],
    },
    fights: {
        type: Array,
        default: () => [],
    },
    changingLocation: {
        type: Boolean,
        default: false,
    },
    locationError: {
        type: String,
        default: '',
    },
    waitingTimerRemaining: {
        type: Number,
        default: 0,
    },
    createMaxPlayers: {
        type: [Number, String, null],
        default: null,
    },
    createWaitMinutes: {
        type: [Number, String, null],
        default: null,
    },
    fillWithBots: {
        type: Boolean,
        default: false,
    },
    formatTime: {
        type: Function,
        required: true,
    },
});

const emit = defineEmits([
    'change-location',
    'open-fight',
    'cancel-fight',
    'create-fight',
    'join-fight',
    'update:createMaxPlayers',
    'update:createWaitMinutes',
    'update:fillWithBots',
]);
</script>

<template>
    <div class="space-y-5">
        <!-- Location Header -->
        <div class="pb-3 border-b border-rpg-wood">
            <h3 class="font-display text-base text-rpg-gold uppercase tracking-wider">
                {{ gameState.location.name }}
            </h3>
            <p class="font-chronicle text-sm text-rpg-muted italic mt-0.5">
                {{ gameState.location.description }}
            </p>
        </div>

        <!-- Waiting Fight Banner -->
        <div
            v-if="gameState.currentFight && gameState.currentFight.state === 'waiting'"
            class="rpg-parchment p-4 flex flex-wrap items-center justify-between gap-3"
        >
            <div>
                <div class="font-display text-sm font-bold text-rpg-ink uppercase">
                    Ожидание боя #{{ gameState.currentFight.id }}
                </div>
                <div class="text-sm text-rpg-ink/80">
                    {{ gameState.currentFight.participant_ids.length }} / {{ gameState.currentFight.max_participants || '∞' }} бойцов
                    <span v-if="waitingTimerRemaining > 0" class="font-mono text-xs ml-2">
                        • {{ formatTime(waitingTimerRemaining) }}
                    </span>
                </div>
            </div>
            <div class="flex gap-2">
                <button
                    @click="emit('open-fight', gameState.currentFight.id)"
                    class="rpg-wax-btn px-3.5 py-1.5 text-xs uppercase font-semibold"
                >
                    Open Fight
                </button>
                <button
                    @click="emit('cancel-fight')"
                    class="rpg-btn px-3 py-1.5 text-xs uppercase font-semibold"
                >
                    Cancel
                </button>
            </div>
        </div>

        <!-- Available Fights & Contract Creation -->
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-2 border-b border-rpg-wood">
                <h4 class="font-display text-xs tracking-widest uppercase text-rpg-gold">
                    Доска контрактов
                </h4>
                <button
                    @click="emit('create-fight')"
                    :disabled="!gameState.canCreateFight"
                    class="rpg-wax-btn px-4 py-1.5 text-xs font-semibold uppercase"
                >
                    + Create Fight
                </button>
            </div>

            <!-- Create Settings -->
            <div class="bg-rpg-inset border border-rpg-wood rounded-sm p-3.5 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="block text-[11px] text-rpg-muted uppercase tracking-wider">
                        Max Players
                        <input
                            :value="createMaxPlayers"
                            @input="emit('update:createMaxPlayers', $event.target.value)"
                            type="number"
                            min="2"
                            class="mt-1 w-full rounded-sm bg-rpg-card border border-rpg-wood text-rpg-text font-mono text-xs px-2.5 py-1.5 focus:border-rpg-gold focus:ring-rpg-gold/30"
                            :placeholder="gameState.location?.max_players ?? '∞'"
                        />
                    </label>
                    <label class="block text-[11px] text-rpg-muted uppercase tracking-wider">
                        Wait Time (min, max 10)
                        <input
                            :value="createWaitMinutes"
                            @input="emit('update:createWaitMinutes', $event.target.value)"
                            type="number"
                            min="1"
                            max="10"
                            step="1"
                            class="mt-1 w-full rounded-sm bg-rpg-card border border-rpg-wood text-rpg-text font-mono text-xs px-2.5 py-1.5 focus:border-rpg-gold focus:ring-rpg-gold/30"
                            :placeholder="gameState.location?.start_timeout_seconds ? Math.ceil(gameState.location.start_timeout_seconds / 60) : 10"
                        />
                    </label>
                </div>
                <label class="flex items-center gap-2 cursor-pointer text-xs text-rpg-text">
                    <input
                        type="checkbox"
                        :checked="fillWithBots"
                        @change="emit('update:fillWithBots', $event.target.checked)"
                        class="rounded-sm bg-rpg-card border-rpg-wood text-rpg-gold focus:ring-rpg-gold/30"
                    />
                    <span>Fill empty slots with NPC bots</span>
                </label>
            </div>

            <!-- Fight List -->
            <div v-if="fights.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div
                    v-for="fight in fights"
                    :key="fight.id"
                    class="p-3 bg-rpg-inset border border-rpg-wood rounded-sm flex flex-col justify-between gap-2.5 hover:border-rpg-gold-dim transition-colors"
                >
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="font-display text-sm text-rpg-text">Контракт #{{ fight.id }}</span>
                            <span class="rpg-badge rpg-badge-wait">{{ fight.state }}</span>
                        </div>
                        <div class="font-mono text-[11px] text-rpg-muted mt-1">
                            {{ fight.participants.length }} / {{ fight.max_participants || '∞' }} бойцов
                            <span v-if="fight.state === 'waiting' && fight.start_timeout_seconds">
                                • {{ formatTime(fight.start_timeout_seconds) }}
                            </span>
                        </div>
                    </div>
                    <button
                        @click="emit('join-fight', fight.id)"
                        :disabled="!gameState.canCreateFight || fight.state !== 'waiting'"
                        class="rpg-btn w-full py-1.5 text-xs font-semibold uppercase tracking-wider"
                    >
                        Join Fight
                    </button>
                </div>
            </div>
            <div v-else class="text-center py-6 text-xs text-rpg-muted bg-rpg-inset border border-dashed border-rpg-wood rounded-sm italic">
                No active fights. Create one!
            </div>
        </div>

        <!-- Travel Locations -->
        <div class="pt-3 border-t border-rpg-wood space-y-2.5">
            <div class="flex items-center justify-between">
                <h4 class="font-display text-xs tracking-widest uppercase text-rpg-gold">
                    Путешествие
                </h4>
                <span class="text-[10px] font-mono uppercase text-rpg-dim">Locations</span>
            </div>

            <div
                v-if="!gameState.canLeaveLocation"
                class="text-xs text-rpg-gold bg-rpg-gold/10 border border-rpg-gold-dim rounded-sm p-2.5"
            >
                You cannot change locations while you are in a fight.
            </div>
            <div v-if="locationError" class="text-xs text-rpg-wax-red-bright">
                {{ locationError }}
            </div>

            <ul v-if="locations.length" class="space-y-2">
                <li
                    v-for="location in locations"
                    :key="location.id"
                    class="flex items-center justify-between gap-3 p-3 bg-rpg-card border border-rpg-wood rounded-sm"
                >
                    <div>
                        <div class="text-xs font-semibold text-rpg-text">{{ location.name }}</div>
                        <div class="text-[11px] text-rpg-muted">{{ location.description }}</div>
                    </div>
                    <button
                        @click="emit('change-location', location.id)"
                        :disabled="changingLocation || !gameState.canLeaveLocation || location.id === gameState.location.id"
                        class="rpg-btn px-3 py-1 text-[11px] font-semibold uppercase tracking-wider shrink-0"
                    >
                        {{ location.id === gameState.location.id ? 'Current' : (changingLocation ? '...' : 'Travel') }}
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
