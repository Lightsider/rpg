<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10 font-ui text-rpg-text"
        style="background: radial-gradient(circle at top, #272019 0%, var(--bg-oak) 75%);"
    >
        <div class="relative z-10 flex flex-col items-center">
            <Link href="/" class="flex flex-col items-center gap-3 group">
                <div class="w-12 h-12 border-2 border-rpg-gold bg-rpg-inset flex items-center justify-center rotate-45 shadow-[0_0_20px_rgba(204,160,84,0.18)] transition-transform group-hover:scale-105">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#cca054" stroke-width="1.8" class="-rotate-45">
                        <path d="M12 2L4 7v6c0 5 3.5 9.5 8 11 4.5-1.5 8-6 8-11V7l-8-5z" />
                    </svg>
                </div>
                <div class="text-center mt-1">
                    <h1 class="font-display text-3xl sm:text-4xl tracking-[0.14em] text-rpg-gold uppercase">
                        Iron Creed
                    </h1>
                    <p class="font-chronicle italic text-sm text-rpg-muted mt-0.5">
                        Сталь, честь и контракт
                    </p>
                </div>
            </Link>
        </div>

        <div class="relative z-10 mt-8 w-full sm:max-w-md rpg-panel px-7 py-8">
            <slot />
        </div>
    </div>
</template>
