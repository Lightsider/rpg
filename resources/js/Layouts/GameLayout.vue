<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';

defineProps({
    fullHeight: {
        type: Boolean,
        default: false,
    },
});

const showingNavigationDropdown = ref(false);
</script>

<template>
    <div
        class="font-ui text-rpg-text flex flex-col"
        :class="fullHeight ? 'h-screen overflow-hidden' : 'min-h-screen'"
        style="background: radial-gradient(circle at top, #272019 0%, var(--bg-oak) 75%);"
    >
        <!-- Top Navigation Bar -->
        <nav
            class="h-14 shrink-0 border-b-2 border-rpg-wood shadow-[0_2px_12px_rgba(0,0,0,0.6)] z-30"
            style="background: linear-gradient(180deg, #2b241d 0%, #1d1813 100%);"
        >
            <div class="mx-auto flex h-full max-w-[1600px] items-center justify-between px-4 sm:px-6">
                <!-- Left: Crest & Brand -->
                <div class="flex items-center gap-6">
                    <Link :href="route('dashboard')" class="flex items-center gap-3 group">
                        <div
                            class="w-7 h-7 border border-rpg-gold bg-rpg-inset flex items-center justify-center rotate-45 transition-transform group-hover:scale-105"
                        >
                            <svg
                                width="13"
                                height="13"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="#cca054"
                                stroke-width="2"
                                class="-rotate-45"
                            >
                                <path d="M12 2L4 7v6c0 5 3.5 9.5 8 11 4.5-1.5 8-6 8-11V7l-8-5z" />
                            </svg>
                        </div>
                        <span class="font-display text-sm sm:text-base tracking-[0.12em] text-rpg-gold uppercase">
                            Iron Creed
                        </span>
                    </Link>

                    <!-- Primary Navigation Tabs -->
                    <div class="hidden sm:flex items-center gap-1 bg-rpg-inset p-1 border border-rpg-wood rounded">
                        <Link
                            :href="route('dashboard')"
                            class="px-3 py-1.5 text-xs font-display tracking-wider uppercase rounded-sm border transition-colors"
                            :class="route().current('dashboard')
                                ? 'bg-[#362d24] border-rpg-gold-dim text-rpg-gold'
                                : 'border-transparent text-rpg-muted hover:text-rpg-text'"
                        >
                            Dashboard
                        </Link>
                        <Link
                            :href="route('game.index')"
                            class="px-3 py-1.5 text-xs font-display tracking-wider uppercase rounded-sm border transition-colors"
                            :class="route().current('game.index')
                                ? 'bg-[#362d24] border-rpg-gold-dim text-rpg-gold'
                                : 'border-transparent text-rpg-muted hover:text-rpg-text'"
                        >
                            Game
                        </Link>
                        <Link
                            :href="route('fights.history')"
                            class="px-3 py-1.5 text-xs font-display tracking-wider uppercase rounded-sm border transition-colors"
                            :class="route().current('fights.history') || route().current('fights.show_history')
                                ? 'bg-[#362d24] border-rpg-gold-dim text-rpg-gold'
                                : 'border-transparent text-rpg-muted hover:text-rpg-text'"
                        >
                            Last Fights
                        </Link>
                    </div>
                </div>

                <!-- Right: Optional Meta Slot & User Menu -->
                <div class="hidden sm:flex items-center gap-4">
                    <slot name="header-meta" />

                    <div class="relative">
                        <Dropdown align="right" width="48" content-classes="py-1 bg-rpg-umber border border-rpg-wood">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="rpg-btn inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium"
                                >
                                    <span>{{ $page.props.auth.user.name }}</span>
                                    <svg
                                        class="h-3.5 w-3.5 text-rpg-muted"
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                            </template>

                            <template #content>
                                <Link
                                    :href="route('profile.edit')"
                                    class="block w-full px-4 py-2 text-start text-xs leading-5 text-rpg-text hover:bg-rpg-card hover:text-rpg-gold transition"
                                >
                                    Profile
                                </Link>
                                <Link
                                    :href="route('logout')"
                                    method="post"
                                    as="button"
                                    class="block w-full px-4 py-2 text-start text-xs leading-5 text-rpg-text hover:bg-rpg-card hover:text-rpg-wax-red-bright transition"
                                >
                                    Log Out
                                </Link>
                            </template>
                        </Dropdown>
                    </div>
                </div>

                <!-- Mobile Hamburger -->
                <div class="flex items-center sm:hidden">
                    <button
                        type="button"
                        @click="showingNavigationDropdown = !showingNavigationDropdown"
                        class="rpg-btn inline-flex items-center justify-center p-2"
                        aria-label="Toggle navigation"
                    >
                        <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path
                                :class="{ hidden: showingNavigationDropdown, 'inline-flex': !showingNavigationDropdown }"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16"
                            />
                            <path
                                :class="{ hidden: !showingNavigationDropdown, 'inline-flex': showingNavigationDropdown }"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Dropdown Menu -->
            <div
                v-show="showingNavigationDropdown"
                class="sm:hidden border-b border-rpg-wood bg-rpg-umber px-4 py-3 space-y-2 shadow-xl"
            >
                <div class="flex flex-col gap-1">
                    <Link
                        :href="route('dashboard')"
                        class="px-3 py-2 text-xs font-display uppercase tracking-wider rounded border"
                        :class="route().current('dashboard')
                            ? 'bg-rpg-card border-rpg-gold-dim text-rpg-gold'
                            : 'border-transparent text-rpg-muted hover:text-rpg-text'"
                    >
                        Dashboard
                    </Link>
                    <Link
                        :href="route('game.index')"
                        class="px-3 py-2 text-xs font-display uppercase tracking-wider rounded border"
                        :class="route().current('game.index')
                            ? 'bg-rpg-card border-rpg-gold-dim text-rpg-gold'
                            : 'border-transparent text-rpg-muted hover:text-rpg-text'"
                    >
                        Game
                    </Link>
                    <Link
                        :href="route('fights.history')"
                        class="px-3 py-2 text-xs font-display uppercase tracking-wider rounded border"
                        :class="route().current('fights.history') || route().current('fights.show_history')
                            ? 'bg-rpg-card border-rpg-gold-dim text-rpg-gold'
                            : 'border-transparent text-rpg-muted hover:text-rpg-text'"
                    >
                        Last Fights
                    </Link>
                </div>
                <div class="border-t border-rpg-wood pt-2 mt-2 space-y-1">
                    <div class="px-3 text-xs text-rpg-gold font-semibold">
                        {{ $page.props.auth.user.name }}
                    </div>
                    <div class="px-3 text-[11px] text-rpg-muted">
                        {{ $page.props.auth.user.email }}
                    </div>
                    <Link
                        :href="route('profile.edit')"
                        class="block px-3 py-1.5 text-xs text-rpg-text hover:text-rpg-gold"
                    >
                        Profile
                    </Link>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="block w-full text-start px-3 py-1.5 text-xs text-rpg-text hover:text-rpg-wax-red-bright"
                    >
                        Log Out
                    </Link>
                </div>
            </div>
        </nav>

        <!-- Optional Page Sub-Header -->
        <header v-if="$slots.header" class="shrink-0 border-b border-rpg-wood/70 bg-rpg-umber/60">
            <div class="mx-auto max-w-[1600px] px-4 py-4 sm:px-6">
                <slot name="header" />
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex-1" :class="fullHeight ? 'min-h-0 flex flex-col' : ''">
            <slot />
        </main>
    </div>
</template>
