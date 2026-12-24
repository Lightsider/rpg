<script setup>
import GameLayout from '@/Layouts/GameLayout.vue';
import CurrencyDisplay from '@/Components/CurrencyDisplay.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, onMounted, computed, onUnmounted, watch } from 'vue';
import FightLog from '@/Components/Fight/FightLog.vue';
import FightMap from '@/Components/Fight/FightMap.vue';
import BlockSelector from '@/Components/Fight/BlockSelector.vue';
import FightActionPanel from '@/Components/Fight/FightActionPanel.vue';
import ChatPanel from '@/Components/Chat/ChatPanel.vue';
import BattleSummaryModal from '@/Components/Fight/BattleSummaryModal.vue';
import CharacterDossier from '@/Components/Game/CharacterDossier.vue';
import LoadoutPanel from '@/Components/Game/LoadoutPanel.vue';
import ShopPanel from '@/Components/Game/ShopPanel.vue';
import LobbyPanel from '@/Components/Game/LobbyPanel.vue';
import {
    getGameState,
    getAvailableFights,
    createFight,
    joinFight,
    cancelFight,
    getCharacterLoadout,
    updateCharacterLoadout,
    equipBackpackItem,
    unequipBackpackItem,
    getLocations,
    changeLocation,
    getFightState,
    submitActions,
    openStore,
    buyStoreItem,
} from '@/api/gameApi';

const page = usePage();
const gameState = ref(null);
const fights = ref([]);
const locations = ref([]);
const loadout = ref({
    stats: { strength: 4, dexterity: 4, constitution: 4, wit: 4 },
    equipment: { main_hand: null, off_hand: null, seal_1: null, seal_2: null, seal_3: null, seal_4: null, helmet: null, chest: null, legs: null, gloves: null },
    backpack: [],
    can_edit: true,
    blocked_reason: null,
});
const loadoutForm = ref({ strength: 4, dexterity: 4, constitution: 4, wit: 4 });
const loadoutErrors = ref({});
const loadoutMessage = ref('');
const savingLoadout = ref(false);

const totalAllowedStats = computed(() => {
    if (!gameState.value?.character) return 0;
    const stats = gameState.value.character.stats;
    return stats.strength + stats.dexterity + stats.constitution + stats.wit + (gameState.value.character.unallocated_stats || 0);
});

const unallocatedStatsInForm = computed(() => {
    if (!loadoutForm.value) return 0;
    const requested = loadoutForm.value.strength + loadoutForm.value.dexterity + loadoutForm.value.constitution + loadoutForm.value.wit;
    return totalAllowedStats.value - requested;
});
const changingLocation = ref(false);
const locationError = ref('');
const showBattleSummary = ref(false);

const storeState = ref(null);
const loadingStore = ref(false);
const buyingItem = ref(false);

const equipmentError = ref('');
const equipmentMessage = ref('');
const savingEquipment = ref(false);

const waitingTimerRemaining = ref(0);
const createMaxPlayers = ref(null);
const createWaitMinutes = ref(null);
const fillWithBots = ref(false);
const lastLocationId = ref(null);

const loading = ref(true);
const error = ref('');

// Battle State
const fightState = ref(null);
const submitting = ref(false);
const logRef = ref(null);
const actionPanelRef = ref(null);
const selectedTile = ref(null);
const selectedEnemy = ref(null);
const selectedBlocks = ref([]);
const actionMode = ref('none');
const centerTab = ref('lobby');
const rightTab = ref('chat');
let countdownInterval = null;
let refreshInterval = null;

const myCharacterId = computed(() => gameState.value?.character?.id);
const myTeam = computed(() => {
    if (!fightState.value?.participants) return null;
    const me = fightState.value.participants.find(p => p.character_id === myCharacterId.value);
    return me?.team || null;
});

const myPosition = computed(() => {
    if (!fightState.value?.positions) return null;
    return fightState.value.positions.find(p => p.character_id === myCharacterId.value) || null;
});
const amICommitted = computed(() => {
    if (!fightState.value?.actions_submitted) return false;
    return fightState.value.actions_submitted.includes(myCharacterId.value);
});
const isFightActive = computed(() => fightState.value?.status === 'active');
const apAvailable = computed(() => {
    let base = 3;
    const offhand = loadout.value.equipment.off_hand;
    if (offhand?.defensive_ap_bonus) base += offhand.defensive_ap_bonus;
    if (offhand?.offhand_ap_bonus) base += offhand.offhand_ap_bonus;
    return base;
});

const maxAttacks = computed(() => {
    let base = 2;
    if (loadout.value.equipment.off_hand?.offhand_ap_bonus) {
        base += loadout.value.equipment.off_hand.offhand_ap_bonus;
    }
    return base;
});

const hasShield = computed(() => !!loadout.value.equipment.off_hand?.defensive_ap_bonus);
const hasDagger = computed(() => !!loadout.value.equipment.off_hand?.offhand_ap_bonus);


const moveCost = computed(() => (selectedTile.value ? 1 + selectedBlocks.value.length : 0));
const apAvailableForQueue = computed(() => (actionMode.value === 'move' ? Math.max(0, apAvailable.value - moveCost.value) : apAvailable.value));

const positionsMap = computed(() => {
    const map = new Map();
    if (fightState.value?.positions) {
        fightState.value.positions.forEach(pos => map.set(`${pos.x},${pos.y}`, pos.character_id));
    }
    return map;
});

const getCharacterAt = (tile) => tile ? (positionsMap.value.get(`${tile.x},${tile.y}`) || null) : null;
const isAdjacentToMe = (tile) => {
    if (!myPosition.value || !tile) return false;
    const dx = Math.abs(myPosition.value.x - tile.x);
    const dy = Math.abs(myPosition.value.y - tile.y);
    return dx <= 1 && dy <= 1 && (dx + dy > 0);
};

const fetchGameData = async () => {
    loading.value = true;
    error.value = '';
    try {
        gameState.value = await getGameState();
        fights.value = await getAvailableFights();
        locations.value = await getLocations();
        if (gameState.value?.location && lastLocationId.value !== gameState.value.location.id) {
            const defaultsMax = gameState.value.location.max_players;
            const defaultsTimeout = gameState.value.location.start_timeout_seconds;
            createMaxPlayers.value = defaultsMax !== undefined ? defaultsMax : null;
            createWaitMinutes.value = defaultsTimeout ? Math.ceil(defaultsTimeout / 60) : null;
            lastLocationId.value = gameState.value.location.id;
        }

        if (gameState.value?.currentFight?.state === 'waiting') {
            if (gameState.value.currentFight.timer_remaining !== undefined) {
                waitingTimerRemaining.value = gameState.value.currentFight.timer_remaining;
            } else if (gameState.value.currentFight.start_timeout_seconds) {
                waitingTimerRemaining.value = gameState.value.currentFight.start_timeout_seconds;
            }
        } else {
            waitingTimerRemaining.value = 0;
        }
        
        // If there's an active or waiting fight, fetch its state
        if (gameState.value.currentFight) {
            await fetchFightState(gameState.value.currentFight.id);
        } else {
            fightState.value = null;
        }

        if (gameState.value?.location?.name === 'Shop') {
            handleOpenStore();
        } else {
            storeState.value = null;
        }
    } catch (e) {
        error.value = e.response?.data?.error || 'Failed to load game data.';
    } finally {
        loading.value = false;
    }
};

const fetchFightState = async (id) => {
    try {
        const data = await getFightState(id);
        if (data && !data.id && data.battle_id) data.id = data.battle_id;
        fightState.value = data;
        startLocalTimer();
        initWebSocket(id);
    } catch (e) {
        console.error("Failed to fetch fight state", e);
    }
};

watch(() => fightState.value?.status, (newStatus, oldStatus) => {
    if (newStatus === 'active' && oldStatus !== 'active') {
        startLocalTimer();
        showBattleSummary.value = false;
    } else if (newStatus === 'finished') {
        stopLocalTimer();
        showBattleSummary.value = true;
    } else if (newStatus === 'waiting') {
        showBattleSummary.value = false;
    }
}, { immediate: true });

let battleChannel = null;

const clearBattleChannel = () => {
    if (battleChannel) {
        window.Echo.leave(`battle.${battleChannel}`);
        battleChannel = null;
    }
};

const initWebSocket = (battleId) => {
    // Cleanup existing channel if any
    if (battleChannel) {
        window.Echo.leave(`battle.${battleChannel}`);
    }
    battleChannel = battleId;

    const onUpdate = (payload) => {
        console.log('[Echo] Battle Update:', payload);
        const data = payload?.payload ?? payload;
        if (fightState.value) {
            fightState.value.round = data.round;
            data.players.forEach(p => {
                const existing = fightState.value.participants.find(part => part.character_id === p.character_id);
                if (existing) existing.hp = p.hp;
                if (existing && p.team) existing.team = p.team;
                if (p.character_id === myCharacterId.value && gameState.value?.character) {
                    gameState.value.character.hp = p.hp;
                }
            });
            fightState.value.positions = data.players.map(p => ({ character_id: p.character_id, x: p.x, y: p.y, team: p.team }));
        }
        if (logRef.value && data.events) {
            logRef.value.pushRound(data.round, data.events);
        }
    };

    const onRoundStarted = (payload) => {
        console.log('[Echo] Round Started:', payload);
        const data = payload?.payload ?? payload;
        if (fightState.value) {
            Object.assign(fightState.value, {
                round: data.round,
                timer_remaining: data.timeout,
                status: 'active',
                actions_submitted: []
            });
            fetchFightState(fightState.value.id);
        }
        clearSelection();
        if (actionPanelRef.value) actionPanelRef.value.clearQueue();
        if (logRef.value) logRef.value.refresh();
    };

    const onBattleEnded = async (payload) => {
        console.log('[Echo] Battle Ended:', payload);
        const data = payload?.payload ?? payload;
        if (fightState.value) fightState.value.status = 'finished';
        stopLocalTimer();
        if (logRef.value && fightState.value?.id) {
            await logRef.value.refresh();
        }
        if (fightState.value?.id) {
            await fetchFightState(fightState.value.id);
        }
        clearBattleChannel();
        await fetchGameData();
    };

    const onBattleJoined = (payload) => {
        console.log('[Echo] Battle Joined:', payload);
        const data = payload?.payload ?? payload;
        // Ensure all required fields exist to prevent UI crashes
        if (!data.actions_submitted) data.actions_submitted = [];
        if (!data.id && data.battle_id) data.id = data.battle_id;
        
        fightState.value = data;
        if (fightState.value && !fightState.value.id && fightState.value.battle_id) {
            fightState.value.id = fightState.value.battle_id;
        }
        startLocalTimer();
        if (logRef.value) logRef.value.refresh();
    };

    const onCommitted = (payload) => {
        console.log('[Echo] Battle Committed:', payload);
        const data = payload?.payload ?? payload;
        if (fightState.value) {
            fightState.value.actions_submitted = data.committed_character_ids;
        }
    };

    window.Echo.private(`battle.${battleId}`)
        .listen('.battle.joined', onBattleJoined)
        .listen('.round.started', onRoundStarted)
        .listen('.battle.updated', onUpdate)
        .listen('.battle.ended', onBattleEnded)
        .listen('.battle.committed', onCommitted);
};

const initCharacterWebSocket = () => {
    const charId = myCharacterId.value;
    window.Echo.private(`character.${charId}`)
        .listen('.character.currency', (payload) => {
            console.log('[Echo] Currency Update:', payload);
            const data = payload?.payload ?? payload;
            if (gameState.value?.character && gameState.value.character.id === data.character_id) {
                gameState.value.character.currency_copper = data.copper;
            }
        })
        .listen('.store.state', (payload) => {
            console.log('[Echo] Store State:', payload);
            const data = payload?.payload ?? payload;
            storeState.value = data.items;
            loadingStore.value = false;
        })
        .listen('.inventory.update', (payload) => {
            console.log('[Echo] Inventory Update:', payload);
            fetchLoadoutData();
        });
};

let locationChannel = null;

const initLocationWebSocket = (locationId) => {
    if (locationChannel === locationId) return;
    if (locationChannel) {
        window.Echo.leave(`location.${locationChannel}`);
    }
    locationChannel = locationId;

    window.Echo.private(`location.${locationId}`)
        .listen('.battle.created', (payload) => {
            console.log('[Echo] Battle Created:', payload);
            const data = payload?.payload ?? payload;
            const exists = fights.value.find(f => f.id === data.battle.id);
            if (!exists) {
                fights.value.push(data.battle);
            }
        })
        .listen('.battle.removed', (payload) => {
            console.log('[Echo] Battle Removed:', payload);
            const data = payload?.payload ?? payload;
            fights.value = fights.value.filter(f => f.id !== data.battle_id);
            if (fightState.value?.id === data.battle_id && fightState.value?.status === 'waiting') {
                if (data.reason === 'cancelled') {
                    alert('The battle was cancelled because there were not enough participants.');
                    handleReturnToLobby();
                }
            }
        });
};


const handleQueueSubmit = async (queuedActions) => {
    if (queuedActions.filter(a => a.type === 'attack').length > maxAttacks.value) {
        return alert(`Max ${maxAttacks.value} attacks.`);
    }
    
    const moveAction = actionMode.value === 'move' && selectedTile.value 
        ? { type: 'move', target: { x: selectedTile.value.x, y: selectedTile.value.y }, blocks: selectedBlocks.value }
        : null;

    if (queuedActions.length + (moveAction ? moveCost.value : 0) > apAvailable.value) return alert('Not enough AP.');
    
    const attackTargetId = actionMode.value === 'attack' && selectedEnemy.value
        ? getCharacterAt(selectedEnemy.value)
        : null;

    let attackCountSeen = 0;
    const normalizedActions = queuedActions.map(action => {
        let type = action.type;
        if (type === 'attack') {
            attackCountSeen++;
            if (attackCountSeen > 2 && loadout.value.equipment.off_hand?.offhand_ap_bonus) {
                type = 'attack_offhand';
            }
        }

        if (type.startsWith('attack') && attackTargetId) {
            return { ...action, type, target_id: attackTargetId };
        }
        return { ...action, type };
    });
    const payload = moveAction ? [...normalizedActions, moveAction] : [...normalizedActions];
    if (!payload.length) return alert('No actions.');

    submitting.value = true;
    try {
        if (!fightState.value?.id) {
            throw new Error('Fight is not ready yet. Please try again in a moment.');
        }
        await submitActions(fightState.value.id, payload);
        await fetchFightState(fightState.value.id);
        if (actionPanelRef.value) actionPanelRef.value.clearQueue();
        clearSelection();
    } catch (e) {
        alert(e.response?.data?.error || e.message || 'Failed to submit.');
    } finally {
        submitting.value = false;
    }
};

const handleCreateFight = async () => {
    try {
        const maxParticipants = createMaxPlayers.value !== null && createMaxPlayers.value !== ''
            ? Number(createMaxPlayers.value)
            : null;
        const waitMinutes = createWaitMinutes.value !== null && createWaitMinutes.value !== ''
            ? Number(createWaitMinutes.value)
            : null;
        if (waitMinutes !== null && waitMinutes > 10) {
            alert('Max wait time is 10 minutes.');
            return;
        }
        const waitSeconds = waitMinutes !== null ? Math.round(waitMinutes * 60) : null;

        const payload = {
            max_participants: maxParticipants,
            start_timeout_seconds: waitSeconds,
            fill_with_bots: fillWithBots.value,
        };
        const response = await createFight(payload);
        fillWithBots.value = false;
        await fetchGameData();
    } catch (e) {
        alert(e.response?.data?.error || 'Failed to create fight');
    }
};

const handleJoinFight = async (id) => {
    try {
        await joinFight(id);
        await fetchGameData();
    } catch (e) {
        alert(e.response?.data?.error || 'Failed to join fight');
    }
};

const handleCancelFight = async () => {
    const id = gameState.value?.currentFight?.id || fightState.value?.id;
    if (!id) return;
    try {
        await cancelFight(id);
        fightState.value = null;
        clearBattleChannel();
        await fetchGameData();
        await fetchLoadoutData();
    } catch (e) {
        alert(e.response?.data?.error || 'Failed to cancel fight');
    }
};

const handleReturnToLobby = async () => {
    fightState.value = null;
    showBattleSummary.value = false;
    stopLocalTimer();
    clearBattleChannel();
    await fetchGameData();
    await fetchLoadoutData();
};

const handleReviewLogs = () => {
    showBattleSummary.value = false;
};

const handleChangeLocation = async (locationId) => {
    if (changingLocation.value) return;
    if (!gameState.value?.canLeaveLocation) {
        locationError.value = 'You cannot change locations while in a fight.';
        return;
    }
    if (gameState.value?.location?.id === locationId) return;

    changingLocation.value = true;
    locationError.value = '';
    try {
        await changeLocation(locationId);
        await fetchGameData();
        if (gameState.value?.location?.id) {
            initLocationWebSocket(gameState.value.location.id);
        }
        if (gameState.value?.location?.name === 'Shop') {
            handleOpenStore();
        } else {
            storeState.value = null;
        }
    } catch (e) {
        locationError.value = e.response?.data?.error || 'Failed to change location.';
    } finally {
        changingLocation.value = false;
    }
};

const handleOpenStore = async () => {
    if (gameState.value?.location?.name === 'Shop') {
        loadingStore.value = true;
        try {
            const response = await openStore(1);
            if (response?.items) {
                storeState.value = response.items;
            }
        } catch (e) {
            console.error("Failed to open store", e);
        } finally {
            loadingStore.value = false;
        }
    } else {
        storeState.value = null;
    }
};

const handleBuyItem = async (storeItemId) => {
    buyingItem.value = true;
    try {
        await buyStoreItem(storeItemId);
    } catch (e) {
        alert(e.response?.data?.error || 'Failed to buy store item');
    } finally {
        buyingItem.value = false;
    }
};

const clearSelection = () => {
    selectedTile.value = selectedEnemy.value = null;
    selectedBlocks.value = [];
    actionMode.value = 'none';
};

const handleTileSelected = (tile) => {
    if (!myPosition.value) return;
    if ((selectedTile.value?.x === tile.x && selectedTile.value?.y === tile.y) || 
        (selectedEnemy.value?.x === tile.x && selectedEnemy.value?.y === tile.y)) return clearSelection();
    
    if (!isAdjacentToMe(tile)) return;
    const cid = getCharacterAt(tile);
    if (cid && cid !== myCharacterId.value) {
        selectedEnemy.value = tile;
        selectedTile.value = null;
        actionMode.value = 'attack';
    } else if (!cid) {
        selectedTile.value = tile;
        selectedEnemy.value = null;
        actionMode.value = 'move';
    }
};

const startLocalTimer = () => {
    stopLocalTimer();
    countdownInterval = setInterval(() => {
        if (fightState.value?.timer_remaining > 0 && fightState.value?.status === 'active') {
            fightState.value.timer_remaining--;
            if (fightState.value.timer_remaining === 0 && fightState.value?.id) {
                fetchFightState(fightState.value.id);
            }
        }

        if (waitingTimerRemaining.value > 0) {
            waitingTimerRemaining.value--;
        }
    }, 1000);

    refreshInterval = setInterval(() => {
        if (fightState.value?.status === 'active' && fightState.value?.id && !submitting.value) {
            fetchFightState(fightState.value.id);
        }
    }, 5000);
};

const stopLocalTimer = () => {
    if (countdownInterval) clearInterval(countdownInterval);
    countdownInterval = null;
    if (refreshInterval) clearInterval(refreshInterval);
    refreshInterval = null;
};

const formatTime = (s) => `${Math.floor(s / 60)}:${(s % 60).toString().padStart(2, '0')}`;

const fetchLoadoutData = async () => {
    try {
        const loadoutData = await getCharacterLoadout();
        loadout.value = {
            ...loadout.value,
            ...loadoutData,
            equipment: loadoutData.equipment ?? { main_hand: null, off_hand: null, seal_1: null, seal_2: null, seal_3: null, seal_4: null, helmet: null, chest: null, legs: null, gloves: null },
            backpack: loadoutData.backpack ?? [],
        };
        Object.assign(loadoutForm.value, {
            strength: loadoutData.stats.strength,
            dexterity: loadoutData.stats.dexterity,
            constitution: loadoutData.stats.constitution,
            wit: loadoutData.stats.wit,
        });
    } catch (e) {
        loadoutErrors.value = { general: e.response?.data?.error || 'Failed to load loadout data.' };
    }
};

const handleUpdateLoadoutStat = ({ key, value }) => {
    loadoutForm.value[key] = value;
};

const handleSaveLoadout = async () => {
    loadoutErrors.value = {};
    loadoutMessage.value = '';
    savingLoadout.value = true;
    try {
        const response = await updateCharacterLoadout(loadoutForm.value);
        if (response.character) gameState.value.character = response.character;
        Object.assign(loadoutForm.value, {
            strength: response.stats.strength,
            dexterity: response.stats.dexterity,
            constitution: response.stats.constitution,
            wit: response.stats.wit,
        });
        loadoutMessage.value = 'Loadout updated.';
        if (response.unequipped && response.unequipped.length > 0) {
            loadoutMessage.value += ` Items unequipped due to requirements: ${response.unequipped.join(', ')}.`;
        }
        await fetchLoadoutData();
        await fetchGameData();
    } catch (e) {
        loadoutErrors.value = e.response?.status === 422 ? e.response.data.errors : { general: e.response?.data?.error || 'Failed to update loadout.' };
    } finally {
        savingLoadout.value = false;
    }
};

const canEquipItem = (item) => {
    if (!item || !gameState.value?.character?.stats) return false;
    return (gameState.value.character.level ?? 1) >= (item.required_level ?? 1) &&
        gameState.value.character.stats.strength >= (item.required_strength ?? 0) &&
        gameState.value.character.stats.wit >= (item.required_wit ?? 0) &&
        gameState.value.character.stats.dexterity >= (item.required_dexterity ?? 0) &&
        gameState.value.character.stats.constitution >= (item.required_constitution ?? 0);
};

const sealSlots = ['seal_1', 'seal_2', 'seal_3', 'seal_4'];
const armorSlotLabels = {
    helmet: 'Helmet',
    chest: 'Chest',
    legs: 'Legs',
    gloves: 'Gloves',
};

const resolveEquipSlot = (item) => {
    if (item?.type === 'seal') {
        const openSlot = sealSlots.find(slot => !loadout.value?.equipment?.[slot]);
        return openSlot || sealSlots[0];
    }
    if (item?.type === 'armor') {
        const subtype = item.armor_subtype;
        const slotBySubtype = {
            helmet: 'helmet',
            body: 'chest',
            boots: 'legs',
            gloves: 'gloves',
        };
        return slotBySubtype[subtype] || 'chest';
    }
    if (item?.type === 'offhand_weapon' || item?.type === 'shield') {
        return 'off_hand';
    }
    return 'main_hand';
};

const handleEquipItem = async (item, slot = null) => {
    if (!item) return;
    equipmentError.value = '';
    equipmentMessage.value = '';
    savingEquipment.value = true;
    try {
        const targetSlot = slot || resolveEquipSlot(item);
        const response = await equipBackpackItem({ item_id: item.id, slot: targetSlot });
        if (response.character) gameState.value.character = response.character;
        if (response.equipment) loadout.value.equipment = response.equipment;
        if (response.backpack) loadout.value.backpack = response.backpack;
        equipmentMessage.value = 'Equipped.';
    } catch (e) {
        equipmentError.value = e.response?.data?.error || 'Failed to equip item.';
    } finally {
        savingEquipment.value = false;
    }
};

const handleUnequipItem = async (slot = 'main_hand') => {
    equipmentError.value = '';
    equipmentMessage.value = '';
    savingEquipment.value = true;
    try {
        const response = await unequipBackpackItem({ slot });
        if (response.character) gameState.value.character = response.character;
        if (response.equipment) loadout.value.equipment = response.equipment;
        if (response.backpack) loadout.value.backpack = response.backpack;
        equipmentMessage.value = 'Unequipped.';
    } catch (e) {
        equipmentError.value = e.response?.data?.error || 'Failed to unequip item.';
    } finally {
        savingEquipment.value = false;
    }
};

onMounted(async () => {
    await fetchGameData();
    await fetchLoadoutData();
    watch(() => gameState.value?.character?.id, (newId) => {
        if (newId) {
            initCharacterWebSocket();
        }
    }, { immediate: true });
    if (gameState.value?.location?.id) {
        initLocationWebSocket(gameState.value.location.id);
    }
});

watch(() => fightState.value?.status, (status) => {
    if (status === 'active') {
        rightTab.value = 'log';
    } else if (!status) {
        rightTab.value = 'chat';
    }
});

onUnmounted(() => {
    if (battleChannel) {
        window.Echo.leave(`battle.${battleChannel}`);
    }
    window.Echo.leave(`character.${myCharacterId.value}`);
    if (locationChannel) {
        window.Echo.leave(`location.${locationChannel}`);
    }
    stopLocalTimer();
});

</script>

<template>
    <Head :title="fightState ? `Fight #${fightState.id}` : 'Game Lobby'" />

    <GameLayout :full-height="true">
        <template #header-meta>
            <div v-if="gameState?.character" class="flex items-center gap-3">
                <CurrencyDisplay :copper="gameState.character.currency_copper || 0" />
                <span v-if="fightState && isFightActive" class="rpg-badge bg-rpg-wax-red/20 border-rpg-wax-red-bright text-[#f3a6a0]">
                    Round {{ fightState.round }}
                </span>
                <span
                    v-if="fightState && isFightActive"
                    class="font-mono text-xs font-bold px-2.5 py-1 rounded-sm border"
                    :class="fightState.timer_remaining <= 5
                        ? 'bg-rpg-wax-red/25 border-rpg-wax-red-bright text-white animate-pulse'
                        : 'bg-rpg-inset border-rpg-gold-dim text-rpg-gold'"
                >
                    {{ formatTime(fightState.timer_remaining) }}
                </span>
                <span v-else-if="gameState?.location" class="text-xs text-rpg-muted font-chronicle italic">
                    {{ gameState.location.name }}
                </span>
            </div>
        </template>

        <div class="flex-1 min-h-0 flex flex-col p-3 max-w-[1600px] w-full mx-auto">
            <div v-if="loading" class="rpg-panel flex-1 flex items-center justify-center">
                <div class="flex flex-col items-center gap-3">
                    <div class="animate-spin rounded-full h-9 w-9 border-2 border-rpg-wood border-t-rpg-gold"></div>
                    <span class="font-mono text-xs uppercase tracking-widest text-rpg-muted">Loading world data...</span>
                </div>
            </div>

            <div
                v-else-if="error"
                class="rpg-panel border-rpg-wax-red-bright/60 bg-rpg-wax-red/10 p-5 text-[#f3a6a0] text-sm"
                role="alert"
            >
                <strong class="font-display uppercase tracking-wider mr-2">Error:</strong>
                <span>{{ error }}</span>
            </div>

            <!-- 3-Column App Shell -->
            <div
                v-else
                class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-[290px_1fr_330px] gap-3 overflow-y-auto lg:overflow-hidden"
            >
                <!-- Left Column: Character Dossier -->
                <aside class="rpg-panel flex flex-col min-h-0 lg:overflow-hidden">
                    <div class="rpg-panel-head px-4 py-2.5 flex items-center justify-between shrink-0">
                        <span>Досье наёмника</span>
                        <span class="font-mono text-[11px] text-rpg-muted">LVL {{ gameState.character.level ?? 1 }}</span>
                    </div>
                    <div class="p-4 flex-1 overflow-y-auto rpg-scrollbar min-h-0">
                        <CharacterDossier
                            :character="gameState.character"
                            :fight-state="fightState"
                        />
                    </div>
                </aside>

                <!-- Center Stage: Arena OR Tabbed Lobby/Shop/Loadout -->
                <section class="rpg-panel flex flex-col min-h-0 lg:overflow-hidden">
                    <!-- Stage Tabs Header (only outside active fight) -->
                    <div v-if="!fightState" class="flex items-center justify-between border-b border-rpg-wood px-2 bg-rpg-inset/50 shrink-0">
                        <div class="flex">
                            <button
                                type="button"
                                class="px-4 py-2.5 font-display text-[11px] tracking-widest uppercase border-b-2 transition-colors"
                                :class="centerTab === 'lobby'
                                    ? 'text-rpg-gold border-rpg-gold bg-rpg-gold/5'
                                    : 'text-rpg-muted border-transparent hover:text-rpg-text'"
                                @click="centerTab = 'lobby'"
                            >
                                {{ gameState.location.name === 'Shop' ? 'Лавка' : 'Контракты' }}
                            </button>
                            <button
                                type="button"
                                class="px-4 py-2.5 font-display text-[11px] tracking-widest uppercase border-b-2 transition-colors"
                                :class="centerTab === 'loadout'
                                    ? 'text-rpg-gold border-rpg-gold bg-rpg-gold/5'
                                    : 'text-rpg-muted border-transparent hover:text-rpg-text'"
                                @click="centerTab = 'loadout'"
                            >
                                Снаряжение (10)
                            </button>
                        </div>
                        <span
                            v-if="unallocatedStatsInForm > 0"
                            class="rpg-badge rpg-badge-wait mr-2"
                        >
                            +{{ unallocatedStatsInForm }} pts
                        </span>
                    </div>
                    <div v-else class="rpg-panel-head px-4 py-2.5 flex items-center justify-between shrink-0">
                        <span>Арена • Бой #{{ fightState.id }}</span>
                        <div class="flex items-center gap-2">
                            <span
                                class="rpg-badge"
                                :class="isFightActive ? 'rpg-badge-ready' : 'rpg-badge-wait'"
                            >
                                {{ fightState.status }}
                            </span>
                            <span v-if="isFightActive" class="font-mono text-[11px] text-rpg-gold">
                                R{{ fightState.round }} • {{ formatTime(fightState.timer_remaining) }}
                            </span>
                        </div>
                    </div>

                    <!-- Stage Body -->
                    <div class="p-4 flex-1 overflow-y-auto rpg-scrollbar min-h-0">
                        <!-- Battle UI -->
                        <div v-if="fightState" class="space-y-4">
                            <div v-if="fightState.status === 'waiting'" class="rpg-parchment p-6 text-center space-y-3">
                                <h3 class="font-display text-base font-bold text-rpg-ink uppercase">Waiting for opponent</h3>
                                <p class="text-base text-rpg-ink/80">Fight #{{ fightState.id }} will automatically begin when a second player joins.</p>
                                <button @click="handleCancelFight" class="rpg-wax-btn px-5 py-2 text-xs uppercase font-semibold">
                                    Cancel Fight
                                </button>
                            </div>

                            <template v-else>
                                <div class="bg-rpg-inset rounded-sm p-3 border border-rpg-wood" v-if="fightState.map && fightState.positions">
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="font-display text-xs tracking-widest uppercase text-rpg-gold">Tactical Map (5×3)</h3>
                                        <span class="text-[11px] text-rpg-muted">Click empty adjacent tile to move or enemy to attack</span>
                                    </div>
                                    <FightMap
                                        :map="fightState.map"
                                        :positions="fightState.positions"
                                        :myCharacterId="myCharacterId"
                                        :myTeam="myTeam"
                                        :selectedTile="selectedTile"
                                        @tileSelected="handleTileSelected"
                                    />
                                </div>

                                <div v-if="amICommitted" class="bg-[#4b8a62]/15 border border-[#4b8a62]/50 p-4 rounded-sm text-center">
                                    <h3 class="font-display text-sm text-[#7ed19a] uppercase tracking-wider mb-1">Actions Submitted</h3>
                                    <p class="text-xs text-rpg-muted">Waiting for opponent or round timer...</p>
                                </div>
                                <div v-else class="space-y-3">
                                    <div v-if="actionMode !== 'none'" class="bg-rpg-card p-3 border border-rpg-wood rounded-sm">
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="font-display text-xs uppercase tracking-wider text-rpg-gold">{{ actionMode }} Action</span>
                                            <button @click="clearSelection" class="text-xs text-rpg-muted hover:text-rpg-gold underline">Clear</button>
                                        </div>
                                        <div v-if="actionMode === 'move'" class="space-y-2">
                                            <div class="text-xs font-mono text-rpg-muted">Target: ({{ selectedTile.x }}, {{ selectedTile.y }})</div>
                                            <BlockSelector v-model="selectedBlocks" />
                                        </div>
                                        <div v-else class="text-xs text-rpg-muted">Click actions below to queue your turn.</div>
                                    </div>
                                    <FightActionPanel
                                        v-if="actionMode !== 'none'"
                                        ref="actionPanelRef"
                                        :apAvailable="apAvailableForQueue"
                                        :maxAttacks="maxAttacks"
                                        :hasShield="hasShield"
                                        :hasDagger="hasDagger"
                                        :disabled="submitting"
                                        @submitActions="handleQueueSubmit"
                                    />
                                    <div v-if="actionMode === 'none'" class="text-xs text-rpg-muted bg-rpg-inset border border-dashed border-rpg-wood rounded-sm p-5 text-center italic">
                                        Select an empty adjacent tile to move, or click an adjacent enemy to attack.
                                    </div>
                                </div>
                            </template>

                            <!-- Battle Results Modal -->
                            <BattleSummaryModal
                                :show="showBattleSummary"
                                :battle="fightState"
                                :myCharacterId="myCharacterId"
                                @close="handleReviewLogs"
                                @closeAndReturn="handleReturnToLobby"
                            />

                            <div v-if="fightState.status === 'finished' && !showBattleSummary" class="mt-3 flex justify-center">
                                <button
                                    @click="handleReturnToLobby"
                                    class="rpg-wax-btn px-7 py-2.5 text-xs font-semibold uppercase"
                                >
                                    Return to Lobby
                                </button>
                            </div>
                        </div>

                        <!-- Loadout Tab (outside fight) -->
                        <LoadoutPanel
                            v-else-if="centerTab === 'loadout'"
                            :loadout="loadout"
                            :loadout-form="loadoutForm"
                            :loadout-errors="loadoutErrors"
                            :loadout-message="loadoutMessage"
                            :saving-loadout="savingLoadout"
                            :unallocated-stats-in-form="unallocatedStatsInForm"
                            :equipment-error="equipmentError"
                            :equipment-message="equipmentMessage"
                            :saving-equipment="savingEquipment"
                            :can-equip-item="canEquipItem"
                            @update-stat="handleUpdateLoadoutStat"
                            @save-loadout="handleSaveLoadout"
                            @equip-item="handleEquipItem"
                            @unequip-item="handleUnequipItem"
                        />

                        <!-- Shop UI -->
                        <ShopPanel
                            v-else-if="gameState.location.name === 'Shop'"
                            :location="gameState.location"
                            :locations="locations"
                            :store-state="storeState"
                            :loading-store="loadingStore"
                            :buying-item="buyingItem"
                            :changing-location="changingLocation"
                            @change-location="handleChangeLocation"
                            @buy-item="handleBuyItem"
                        />

                        <!-- Lobby UI -->
                        <LobbyPanel
                            v-else
                            :game-state="gameState"
                            :locations="locations"
                            :fights="fights"
                            :changing-location="changingLocation"
                            :location-error="locationError"
                            :waiting-timer-remaining="waitingTimerRemaining"
                            v-model:create-max-players="createMaxPlayers"
                            v-model:create-wait-minutes="createWaitMinutes"
                            v-model:fill-with-bots="fillWithBots"
                            :format-time="formatTime"
                            @change-location="handleChangeLocation"
                            @open-fight="fetchFightState"
                            @cancel-fight="handleCancelFight"
                            @create-fight="handleCreateFight"
                            @join-fight="handleJoinFight"
                        />
                    </div>
                </section>

                <!-- Right Column: Chronicle Log & Chat -->
                <aside class="rpg-panel flex flex-col min-h-0 lg:overflow-hidden">
                    <div class="flex border-b border-rpg-wood shrink-0 bg-rpg-inset/50">
                        <button
                            v-if="fightState"
                            type="button"
                            class="flex-1 py-2.5 font-display text-[11px] tracking-widest uppercase border-b-2 transition-colors"
                            :class="rightTab === 'log'
                                ? 'text-rpg-gold border-rpg-gold bg-rpg-gold/5'
                                : 'text-rpg-muted border-transparent hover:text-rpg-text'"
                            @click="rightTab = 'log'"
                        >
                            Хроника
                        </button>
                        <button
                            type="button"
                            class="flex-1 py-2.5 font-display text-[11px] tracking-widest uppercase border-b-2 transition-colors"
                            :class="rightTab === 'chat' || !fightState
                                ? 'text-rpg-gold border-rpg-gold bg-rpg-gold/5'
                                : 'text-rpg-muted border-transparent hover:text-rpg-text'"
                            @click="rightTab = 'chat'"
                        >
                            Чат
                        </button>
                    </div>

                    <div v-if="fightState" v-show="rightTab === 'log'" class="p-3 flex-1 min-h-0 flex flex-col overflow-hidden">
                        <FightLog
                            ref="logRef"
                            :fightId="fightState.id"
                            :fightStatus="fightState.status"
                            :fightNumber="fightState.id"
                            :participants="fightState.participants || []"
                            class="!h-full flex-1"
                        />
                    </div>

                    <div v-show="rightTab === 'chat' || !fightState" class="flex-1 min-h-0 flex flex-col overflow-hidden">
                        <ChatPanel
                            :character="gameState.character"
                            :location="gameState.location"
                            :currentFight="gameState.currentFight"
                        />
                    </div>
                </aside>
            </div>
        </div>
    </GameLayout>
</template>
