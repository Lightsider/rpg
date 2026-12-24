<script setup>
import { computed } from 'vue';

const props = defineProps({
    map: { type: Object, required: true },
    positions: { type: Array, required: true },
    myCharacterId: { type: Number, required: true },
    myTeam: { type: String, default: null },
    selectedTile: { type: Object, default: null },
});

const emit = defineEmits(['tileSelected']);

const gridStyle = computed(() => ({
    gridTemplateColumns: `repeat(${props.map.width}, 1fr)`,
}));

const myPosition = computed(() => {
    return props.positions.find(p => p.character_id === props.myCharacterId) || null;
});

const isAdjacent = (x, y) => {
    if (!myPosition.value) return false;
    const dx = Math.abs(myPosition.value.x - x);
    const dy = Math.abs(myPosition.value.y - y);
    return dx <= 1 && dy <= 1 && (dx + dy > 0);
};

const getFighterAt = (x, y) => {
    return props.positions.find(p => p.x === x && p.y === y) || null;
};

const getTeamClass = (fighter) => {
    if (!fighter?.team) return 'fighter-neutral';
    return fighter.team === 'blue' ? 'fighter-blue' : 'fighter-red';
};

const getInitials = (fighter) => {
    if (!fighter) return '';
    if (fighter.name) {
        return fighter.name
            .split(/\s+/)
            .map(w => w[0])
            .join('')
            .slice(0, 2)
            .toUpperCase();
    }
    return fighter.character_id === props.myCharacterId ? 'ME' : `#${fighter.character_id}`;
};

const isSelected = (x, y) => {
    return props.selectedTile && props.selectedTile.x === x && props.selectedTile.y === y;
};

const handleClick = (x, y) => {
    emit('tileSelected', { x, y });
};
</script>

<template>
    <div class="arena-wrap">
        <div class="fight-map" :style="gridStyle">
            <div v-for="y in map.height" :key="`row-${y}`" class="row">
                <div
                    v-for="x in map.width"
                    :key="`tile-${x}-${y}`"
                    class="tile"
                    :class="{
                        'tile-player': myPosition && myPosition.x === (x - 1) && myPosition.y === (y - 1),
                        'tile-adjacent': isAdjacent(x - 1, y - 1),
                        'tile-selected': isSelected(x - 1, y - 1),
                    }"
                    @click="handleClick(x - 1, y - 1)"
                >
                    <div class="tile-coord">{{ x - 1 }},{{ y - 1 }}</div>

                    <div
                        v-if="getFighterAt(x - 1, y - 1)"
                        class="fighter"
                        :class="[
                            getFighterAt(x - 1, y - 1).character_id === myCharacterId ? 'fighter-me' : 'fighter-enemy',
                            getTeamClass(getFighterAt(x - 1, y - 1)),
                            getFighterAt(x - 1, y - 1).hp <= 0 ? 'fighter-dead opacity-55' : '',
                        ]"
                    >
                        <svg
                            v-if="getFighterAt(x - 1, y - 1).hp <= 0"
                            xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 text-rpg-muted"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        <span v-else class="font-display text-xs font-bold tracking-wider">
                            {{ getInitials(getFighterAt(x - 1, y - 1)) }}
                        </span>

                        <span class="fighter-hp">
                            {{ getFighterAt(x - 1, y - 1).hp }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.arena-wrap {
    background: radial-gradient(ellipse at center, #2d251c 0%, #17130f 100%);
    border: 1px solid var(--border-wood);
    border-radius: 4px;
    padding: 10px;
}

.fight-map {
    display: grid;
    gap: 8px;
}

.row {
    display: contents;
}

.tile {
    background: linear-gradient(160deg, #352d24 0%, #241e18 100%);
    border: 1px solid #4d4032;
    border-radius: 4px;
    min-height: 74px;
    position: relative;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05), 0 3px 6px rgba(0, 0, 0, 0.35);
    transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
}

.tile:hover {
    border-color: var(--gold);
    background: linear-gradient(160deg, #3f352a 0%, #2b231c 100%);
}

.tile-player {
    border-color: var(--gold-dim);
    box-shadow: inset 0 0 12px rgba(204, 160, 84, 0.16);
}

.tile-adjacent {
    background: linear-gradient(160deg, #2d353f 0%, #1e242b 100%);
    border-color: rgba(101, 132, 166, 0.6);
}

.tile-selected {
    border: 1.5px solid var(--gold);
    box-shadow: 0 0 14px rgba(204, 160, 84, 0.3);
}

.tile-coord {
    position: absolute;
    top: 4px;
    left: 6px;
    font-family: 'JetBrains Mono', monospace;
    font-size: 9px;
    color: var(--text-dim);
}

.fighter {
    width: 44px;
    height: 44px;
    border-radius: 6px;
    background: var(--bg-umber);
    border: 2px solid var(--border-wood);
    color: var(--text-warm);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.55);
}

.fighter-me {
    box-shadow: 0 0 0 1px rgba(204, 160, 84, 0.55), 0 4px 12px rgba(0, 0, 0, 0.6);
}

.fighter-blue {
    border-color: var(--cobalt-bright);
}

.fighter-red {
    border-color: var(--wax-red-bright);
}

.fighter-neutral {
    border-color: var(--text-muted);
}

.fighter-hp {
    position: absolute;
    bottom: -8px;
    background: var(--bg-oak);
    border: 1px solid var(--border-wood);
    border-radius: 2px;
    padding: 0 5px;
    font-family: 'JetBrains Mono', monospace;
    font-size: 9px;
    line-height: 14px;
    color: var(--text-warm);
}
</style>
