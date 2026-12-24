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
    <div class="space-y-4">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-rpg-wood">
            <div>
                <h3 class="font-display text-base text-rpg-gold uppercase tracking-wider">Лавка оружейника</h3>
                <p class="font-chronicle text-sm text-rpg-muted italic mt-0.5">{{ location.description }}</p>
            </div>
            <button
                v-for="loc in locations.filter(l => l.name !== 'Shop')"
                :key="loc.id"
                @click="emit('change-location', loc.id)"
                :disabled="changingLocation"
                class="rpg-btn px-3 py-1.5 text-xs font-semibold uppercase tracking-wider shrink-0"
            >
                Leave Shop
            </button>
        </div>

        <div v-if="loadingStore" class="text-center py-8 text-xs font-mono uppercase tracking-wider text-rpg-muted bg-rpg-inset border border-dashed border-rpg-wood rounded-sm">
            Loading store inventory...
        </div>
        <div v-else-if="!storeState || storeState.length === 0" class="rpg-parchment p-6 text-center text-base italic">
            The merchant has nothing to sell right now.
        </div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div
                v-for="item in storeState"
                :key="item.store_item_id"
                class="flex flex-col justify-between p-3.5 bg-rpg-inset border border-rpg-wood rounded-sm hover:border-rpg-gold-dim transition-colors gap-3"
            >
                <div>
                    <div class="flex justify-between items-start gap-2 pb-2 border-b border-rpg-wood/70">
                        <h4 class="font-display text-sm text-rpg-text leading-snug">{{ item.item.name }}</h4>
                        <span class="rpg-badge rpg-badge-wait shrink-0">{{ item.item.type }}</span>
                    </div>

                    <div class="mt-2 text-xs font-mono">
                        <span class="text-rpg-muted">Price: </span>
                        <span class="text-[#e6c767] font-bold">
                            {{ item.price === 0 ? 'Free' : item.price + ' C' }}
                        </span>
                    </div>

                    <div class="text-[11px] font-mono text-rpg-muted space-y-0.5 mt-2">
                        <div v-if="item.item.min_damage || item.item.max_damage">
                            DMG: <span class="text-rpg-text">{{ item.item.min_damage }}-{{ item.item.max_damage }}</span>
                            <span v-if="item.item.damage_type"> ({{ item.item.damage_type }})</span>
                        </div>
                        <div v-if="item.item.flat_crit_bonus">Crit Chance: +{{ item.item.flat_crit_bonus }}%</div>
                        <div v-if="item.item.max_damage_rating">Power: {{ item.item.max_damage_rating }}</div>
                        <div v-if="item.item.archetype">Archetype: <span class="capitalize text-rpg-text">{{ item.item.archetype }}</span></div>
                        <div v-if="item.item.required_dexterity || item.item.required_constitution" class="text-rpg-dim">
                            Req:
                            <span v-if="item.item.required_dexterity"> DEX {{ item.item.required_dexterity }}</span>
                            <span v-if="item.item.required_constitution"> CON {{ item.item.required_constitution }}</span>
                        </div>
                        <div v-else-if="item.item.required_strength || item.item.required_wit" class="text-rpg-dim">
                            Req:
                            <span v-if="item.item.required_level > 1"> LVL {{ item.item.required_level }}</span>
                            <span v-if="item.item.required_strength"> STR {{ item.item.required_strength }}</span>
                            <span v-if="item.item.required_wit"> WIT {{ item.item.required_wit }}</span>
                        </div>
                    </div>
                </div>

                <button
                    @click="emit('buy-item', item.store_item_id)"
                    :disabled="buyingItem"
                    class="rpg-btn w-full py-2 text-xs font-semibold uppercase tracking-wider"
                >
                    {{ buyingItem ? 'Processing...' : 'Buy' }}
                </button>
            </div>
        </div>
    </div>
</template>
