<script setup>
import { computed } from 'vue';

const props = defineProps({
    copper: {
        type: Number,
        required: true,
        default: 0,
    },
});

const split = computed(() => {
    const gold = Math.floor(props.copper / 100);
    const remaining = props.copper % 100;
    const silver = Math.floor(remaining / 10);
    const copper = remaining % 10;

    return { gold, silver, copper };
});
</script>

<template>
    <div
        class="inline-flex items-center gap-3 bg-rpg-inset px-3 py-1 rounded border border-rpg-wood font-mono text-xs"
        title="Gold / Silver / Copper"
    >
        <div v-if="split.gold > 0" class="inline-flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-[#d4af37] shadow-[0_0_6px_rgba(212,175,55,0.45)]"></span>
            <span class="text-[#e6c767] font-bold">{{ split.gold }}</span>
            <span class="text-[10px] text-rpg-gold-dim uppercase tracking-tight">G</span>
        </div>
        <div v-if="split.silver > 0 || split.gold > 0" class="inline-flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-[#b8c2cc]"></span>
            <span class="text-[#d6dde4] font-bold">{{ split.silver }}</span>
            <span class="text-[10px] text-rpg-muted uppercase tracking-tight">S</span>
        </div>
        <div class="inline-flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-[#b86f43]"></span>
            <span class="text-[#df9a6d] font-bold">{{ split.copper }}</span>
            <span class="text-[10px] text-[#9b603c] uppercase tracking-tight">C</span>
        </div>
    </div>
</template>
