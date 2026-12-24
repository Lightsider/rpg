<script setup>
const props = defineProps({
    modelValue: {
        type: [String, Array],
        default: 'torso',
    },
    mode: {
        type: String,
        default: 'single', // 'single' | 'multi'
    },
    tone: {
        type: String,
        default: 'attack', // 'attack' | 'block'
    },
});

const emit = defineEmits(['update:modelValue']);

const zones = [
    { key: 'head', label: 'Head', short: 'H', path: 'M55,10 L85,10 L88,36 L52,36 Z' },
    { key: 'torso', label: 'Torso', short: 'C', path: 'M46,40 L94,40 L90,94 L50,94 Z' },
    { key: 'left_arm', label: 'Left Arm', short: 'LA', path: 'M22,42 L42,42 L38,94 L18,92 Z' },
    { key: 'right_arm', label: 'Right Arm', short: 'RA', path: 'M98,42 L118,42 L122,92 L102,94 Z' },
    { key: 'legs', label: 'Legs', short: 'L', path: 'M50,98 L68,98 L66,150 L46,150 Z M72,98 L90,98 L94,150 L74,150 Z' },
];

const isSelected = (key) => {
    if (props.mode === 'multi') {
        return Array.isArray(props.modelValue) && props.modelValue.includes(key);
    }
    return props.modelValue === key;
};

const toggleZone = (key) => {
    if (props.mode === 'multi') {
        const current = Array.isArray(props.modelValue) ? props.modelValue : [];
        const next = current.includes(key)
            ? current.filter(z => z !== key)
            : [...current, key];
        emit('update:modelValue', next);
    } else {
        emit('update:modelValue', key);
    }
};
</script>

<template>
    <div class="flex flex-col items-center gap-2">
        <svg viewBox="0 0 140 160" class="w-32 h-36 select-none">
            <path
                v-for="zone in zones"
                :key="zone.key"
                :d="zone.path"
                class="zone-shape"
                :class="{
                    'zone-active-attack': isSelected(zone.key) && tone !== 'block',
                    'zone-active-block': isSelected(zone.key) && tone === 'block',
                }"
                @click="toggleZone(zone.key)"
            >
                <title>{{ zone.label }}</title>
            </path>
            <!-- Subtle visor slit on helmet -->
            <path d="M58,20 H82 V23 H72 V30 H68 V23 H58 Z" fill="#161310" pointer-events="none" opacity="0.65" />
        </svg>

        <div class="flex flex-wrap justify-center gap-1">
            <button
                v-for="zone in zones"
                :key="`btn-${zone.key}`"
                type="button"
                class="px-2 py-0.5 text-[10px] font-mono uppercase rounded-sm border transition-colors"
                :class="isSelected(zone.key)
                    ? (tone === 'block'
                        ? 'bg-rpg-cobalt border-rpg-cobalt-bright text-white'
                        : 'bg-rpg-wax-red border-rpg-wax-red-bright text-white')
                    : 'bg-rpg-inset border-rpg-wood text-rpg-muted hover:text-rpg-text hover:border-rpg-gold-dim'"
                @click="toggleZone(zone.key)"
            >
                {{ zone.short }}
            </button>
        </div>
    </div>
</template>

<style scoped>
.zone-shape {
    fill: #29231d;
    stroke: #574838;
    stroke-width: 1.5;
    cursor: pointer;
    transition: fill 0.15s ease, stroke 0.15s ease;
}

.zone-shape:hover {
    fill: #3a3128;
    stroke: #cca054;
}

.zone-active-attack {
    fill: rgba(150, 47, 40, 0.55);
    stroke: #c9574f;
    stroke-width: 2;
}

.zone-active-block {
    fill: rgba(60, 99, 140, 0.55);
    stroke: #6584a6;
    stroke-width: 2;
}
</style>
