<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    required: true,
});

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-sm bg-rpg-inset border border-rpg-wood text-rpg-text placeholder:text-rpg-dim shadow-sm focus:border-rpg-gold focus:ring-rpg-gold/30"
        v-model="model"
        ref="input"
    />
</template>
