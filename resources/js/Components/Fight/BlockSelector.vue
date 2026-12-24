<script setup>
import TargetZoneMannequin from '@/Components/Fight/TargetZoneMannequin.vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);
</script>

<template>
    <div class="bg-rpg-inset border border-rpg-wood rounded-sm p-3 flex flex-col items-center gap-1.5">
        <div class="text-[10px] font-display uppercase tracking-widest text-rpg-cobalt-bright">
            Зоны блока при движении
        </div>
        <TargetZoneMannequin
            :model-value="props.modelValue"
            mode="multi"
            tone="block"
            @update:model-value="emit('update:modelValue', $event)"
        />
    </div>
</template>
