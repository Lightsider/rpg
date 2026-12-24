<script setup>
import GameLayout from '@/Layouts/GameLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Dashboard" />

    <GameLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg tracking-wider text-rpg-gold uppercase">
                    Зал гильдии
                </h2>
                <span class="rpg-badge rpg-badge-wait">Ready for duty</span>
            </div>
        </template>

        <div class="py-10">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="rpg-panel overflow-hidden">
                    <div class="rpg-panel-head px-5 py-3 flex items-center justify-between">
                        <span>Приветствие</span>
                        <span class="font-mono text-[11px] text-rpg-muted">{{ $page.props.auth.user.name }}</span>
                    </div>
                    <div class="p-6 space-y-5">
                        <div class="rpg-parchment p-4 text-base leading-relaxed">
                            Добро пожаловать, <strong>{{ $page.props.auth.user.name }}</strong>.
                            Вы вошли в учётную запись. Выберите арену для поединка, проверьте
                            снаряжение или откройте хронику прошлых сражений.
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <Link
                                :href="route('game.index')"
                                class="block p-4 bg-rpg-card border border-rpg-wood rounded hover:border-rpg-gold-dim transition group"
                            >
                                <div class="font-display text-sm text-rpg-gold uppercase tracking-wider mb-1">
                                    Game Lobby
                                </div>
                                <p class="text-xs text-rpg-muted">
                                    Снаряжение, контракты, лавка и активные бои на сетке 5×3.
                                </p>
                            </Link>

                            <Link
                                :href="route('fights.history')"
                                class="block p-4 bg-rpg-card border border-rpg-wood rounded hover:border-rpg-gold-dim transition group"
                            >
                                <div class="font-display text-sm text-rpg-gold uppercase tracking-wider mb-1">
                                    Last Fights
                                </div>
                                <p class="text-xs text-rpg-muted">
                                    Архив завершённых схваток, урон и подробные логи раундов.
                                </p>
                            </Link>

                            <Link
                                :href="route('profile.edit')"
                                class="block p-4 bg-rpg-card border border-rpg-wood rounded hover:border-rpg-gold-dim transition group"
                            >
                                <div class="font-display text-sm text-rpg-gold uppercase tracking-wider mb-1">
                                    Profile
                                </div>
                                <p class="text-xs text-rpg-muted">
                                    Управление учётной записью, почтой и паролем.
                                </p>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </GameLayout>
</template>
