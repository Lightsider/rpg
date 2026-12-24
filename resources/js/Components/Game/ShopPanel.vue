<script setup>
defineProps({
    location: {
        type: Object,
        required: true,
    },
    locations: {
        type: Array,
        default: () => [],
    },
    storeState: {
        type: Array,
        default: null,
    },
    loadingStore: {
        type: Boolean,
        default: false,
    },
    buyingItem: {
        type: Boolean,
        default: false,
    },
    changingLocation: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['change-location', 'buy-item']);
</script>

<template>
    <div>
        <div class="flex items-center justify-between mb-6 pb-4 border-b">
            <div>
                <h3 class="text-xl font-black text-gray-900 tracking-tight">The Merchant</h3>
                <p class="text-sm text-gray-500 italic mt-1">{{ location.description }}</p>
            </div>
            <button
                v-for="loc in locations.filter(l => l.name !== 'Shop')"
                :key="loc.id"
                @click="emit('change-location', loc.id)"
                :disabled="changingLocation"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2 px-4 rounded text-sm transition-colors border"
            >
                Leave Shop
            </button>
        </div>

        <div v-if="loadingStore" class="text-center py-8 text-gray-500 bg-gray-50 rounded border border-dashed">
            Loading store inventory...
        </div>
        <div v-else-if="!storeState || storeState.length === 0" class="text-center py-8 text-gray-500 bg-gray-50 rounded border border-dashed">
            The merchant has nothing to sell right now.
        </div>
        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="item in storeState"
                :key="item.store_item_id"
                class="flex flex-col justify-between p-4 border rounded shadow-sm bg-white hover:border-gray-300 transition-colors"
            >
                <div class="mb-3 border-b border-gray-100 pb-3">
                    <div class="flex justify-between items-start">
                        <h4 class="font-bold text-gray-800 text-lg leading-tight">{{ item.item.name }}</h4>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-50 text-blue-700 uppercase tracking-wider">
                            {{ item.item.type }}
                        </span>
                    </div>
                    <div class="text-sm text-gray-500 mt-2 font-medium">
                        Price:
                        <span class="text-yellow-600 font-bold ml-1">
                            {{ item.price === 0 ? 'Free' : item.price + ' copper' }}
                        </span>
                    </div>
                    <div class="text-xs text-gray-600 space-y-1 mt-2">
                        <div v-if="item.item.min_damage || item.item.max_damage">
                            Damage: {{ item.item.min_damage }}-{{ item.item.max_damage }}<span v-if="item.item.damage_type"> ({{ item.item.damage_type }})</span>
                        </div>
                        <div v-if="item.item.flat_crit_bonus">Crit Chance: +{{ item.item.flat_crit_bonus }}%</div>
                        <div v-if="item.item.max_damage_rating">Power: {{ item.item.max_damage_rating }}</div>
                        <div v-if="item.item.archetype">Archetype: <span class="capitalize">{{ item.item.archetype }}</span></div>
                        <div v-if="item.item.required_dexterity || item.item.required_constitution">
                            Requirements:
                            <span v-if="item.item.required_dexterity"> DEX {{ item.item.required_dexterity }}</span>
                            <span v-if="item.item.required_constitution"> CON {{ item.item.required_constitution }}</span>
                        </div>
                        <div v-else-if="item.item.required_strength || item.item.required_wit">
                            Requirements:
                            <span v-if="item.item.required_level > 1"> LVL {{ item.item.required_level }}</span>
                            <span v-if="item.item.required_strength"> STR {{ item.item.required_strength }}</span>
                            <span v-if="item.item.required_wit"> WIT {{ item.item.required_wit }}</span>
                        </div>
                    </div>
                </div>
                <button
                    @click="emit('buy-item', item.store_item_id)"
                    :disabled="buyingItem"
                    class="w-full bg-gray-900 hover:bg-gray-800 text-white font-bold py-2.5 px-4 rounded text-sm transition-colors disabled:opacity-50"
                >
                    {{ buyingItem ? 'Processing...' : 'Buy' }}
                </button>
            </div>
        </div>
    </div>
</template>
