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
    <div>
        <h3 class="text-lg font-bold mb-2">Location: {{ gameState.location.name }}</h3>
        <p class="text-gray-600 mb-6 italic">{{ gameState.location.description }}</p>

        <div class="mb-6 border-b pb-4">
            <div class="flex items-center justify-between mb-2">
                <h4 class="font-semibold text-lg text-gray-800">Travel</h4>
                <span class="text-xs uppercase tracking-wide text-gray-400">Locations</span>
            </div>
            <p class="text-sm text-gray-500 mb-3">Choose where to go next.</p>
            <div v-if="!gameState.canLeaveLocation" class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded p-3 mb-3">
                You cannot change locations while you are in a fight.
            </div>
            <div v-if="locationError" class="text-sm text-red-600 mb-2">
                {{ locationError }}
            </div>
            <ul v-if="locations.length" class="space-y-2">
                <li
                    v-for="location in locations"
                    :key="location.id"
                    class="flex items-center justify-between p-3 border rounded bg-gray-50"
                >
                    <div>
                        <div class="font-medium text-gray-800">{{ location.name }}</div>
                        <div class="text-xs text-gray-500">{{ location.description }}</div>
                    </div>
                    <button
                        @click="emit('change-location', location.id)"
                        :disabled="changingLocation || !gameState.canLeaveLocation || location.id === gameState.location.id"
                        class="text-xs font-semibold px-3 py-1.5 rounded border"
                        :class="location.id === gameState.location.id
                            ? 'bg-gray-200 text-gray-600 border-gray-200'
                            : 'bg-gray-900 text-white border-gray-900 hover:bg-gray-800'"
                    >
                        {{ location.id === gameState.location.id ? 'Current' : (changingLocation ? 'Traveling...' : 'Travel') }}
                    </button>
                </li>
            </ul>
            <div v-else class="text-sm text-gray-500 bg-gray-50 border border-dashed rounded p-3">
                No locations available.
            </div>
        </div>

        <div
            v-if="gameState.currentFight && gameState.currentFight.state === 'waiting'"
            class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded flex justify-between items-center"
        >
            <div>
                <div class="font-semibold text-yellow-800">You are waiting in Fight #{{ gameState.currentFight.id }}</div>
                <div class="text-sm text-yellow-700">
                    {{ gameState.currentFight.participant_ids.length }} / {{ gameState.currentFight.max_participants || '∞' }} joined
                </div>
                <div v-if="waitingTimerRemaining > 0" class="text-xs text-yellow-700 mt-1">
                    Starts in {{ formatTime(waitingTimerRemaining) }}
                </div>
            </div>
            <div class="flex gap-2">
                <button
                    @click="emit('open-fight', gameState.currentFight.id)"
                    class="bg-yellow-600 hover:bg-yellow-700 text-white py-2 px-4 rounded text-sm font-bold"
                >
                    Open Fight
                </button>
                <button
                    @click="emit('cancel-fight')"
                    class="bg-gray-800 text-white py-2 px-4 rounded text-sm font-bold"
                >
                    Cancel
                </button>
            </div>
        </div>

        <div class="flex justify-between items-center border-b pb-2 mb-4">
            <h4 class="font-semibold text-lg text-red-800">Available Fights</h4>
            <div class="flex flex-col items-end">
                <div class="mb-4">
                    <label class="flex items-center space-x-2 cursor-pointer group">
                        <input
                            type="checkbox"
                            :checked="fillWithBots"
                            @change="emit('update:fillWithBots', $event.target.checked)"
                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                        />
                        <span class="text-sm font-medium text-gray-700 group-hover:text-indigo-600 transition-colors">
                            Fill with bots
                        </span>
                    </label>
                    <p class="mt-1 text-xs text-gray-500 italic">
                        If enabled, empty slots will be populated with NPC bots when the fight starts.
                    </p>
                </div>
                <button
                    @click="emit('create-fight')"
                    :disabled="!gameState.canCreateFight"
                    class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded shadow disabled:opacity-50"
                >
                    Create New Fight
                </button>
            </div>
        </div>

        <div class="mb-5 p-4 bg-gray-50 border rounded">
            <div class="text-xs uppercase tracking-wide text-gray-500 mb-3">Create Settings</div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label class="text-sm text-gray-700">
                    Max Players
                    <input
                        :value="createMaxPlayers"
                        @input="emit('update:createMaxPlayers', $event.target.value)"
                        type="number"
                        min="2"
                        class="mt-1 w-full border rounded px-2 py-1.5 text-sm"
                        :placeholder="gameState.location?.max_players ?? '∞'"
                    />
                </label>
                <label class="text-sm text-gray-700">
                    Wait Time (minutes, max 10)
                    <input
                        :value="createWaitMinutes"
                        @input="emit('update:createWaitMinutes', $event.target.value)"
                        type="number"
                        min="1"
                        max="10"
                        step="1"
                        class="mt-1 w-full border rounded px-2 py-1.5 text-sm"
                        :placeholder="gameState.location?.start_timeout_seconds ? Math.ceil(gameState.location.start_timeout_seconds / 60) : 10"
                    />
                </label>
            </div>
            <div class="text-xs text-gray-500 mt-2">Leave empty to use location defaults.</div>
        </div>

        <ul v-if="fights.length > 0" class="space-y-3">
            <li
                v-for="fight in fights"
                :key="fight.id"
                class="flex items-center justify-between p-4 border rounded hover:border-red-300 transition-colors"
            >
                <div>
                    <div class="font-medium">Fight #{{ fight.id }}</div>
                    <div class="text-sm text-gray-500">
                        Status: <span class="uppercase font-semibold text-yellow-600">{{ fight.state }}</span> -
                        {{ fight.participants.length }} / {{ fight.max_participants || '∞' }}
                    </div>
                    <div v-if="fight.state === 'waiting' && fight.start_timeout_seconds" class="text-xs text-gray-400 mt-1">
                        Starts in {{ formatTime(fight.start_timeout_seconds) }}
                    </div>
                </div>
                <button
                    @click="emit('join-fight', fight.id)"
                    :disabled="!gameState.canCreateFight || fight.state !== 'waiting'"
                    class="bg-gray-800 hover:bg-gray-900 text-white py-1.5 px-4 rounded text-sm disabled:opacity-50"
                >
                    Join Fight
                </button>
            </li>
        </ul>
        <div v-else class="text-center py-8 text-gray-500 bg-gray-50 rounded border border-dashed">
            No active fights. Create one!
        </div>
    </div>
</template>
