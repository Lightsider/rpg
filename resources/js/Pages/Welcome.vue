<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
});
</script>

<template>
    <Head title="Iron Creed" />

    <div
        class="min-h-screen flex flex-col font-ui text-rpg-text"
        style="background: radial-gradient(circle at top, #272019 0%, var(--bg-oak) 75%);"
    >
        <header class="border-b border-rpg-wood bg-rpg-umber/70 backdrop-blur-sm">
            <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 border border-rpg-gold bg-rpg-inset flex items-center justify-center rotate-45">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#cca054" stroke-width="2" class="-rotate-45">
                            <path d="M12 2L4 7v6c0 5 3.5 9.5 8 11 4.5-1.5 8-6 8-11V7l-8-5z" />
                        </svg>
                    </div>
                    <span class="font-display text-base tracking-[0.14em] text-rpg-gold uppercase">
                        Iron Creed
                    </span>
                </div>

                <nav v-if="canLogin" class="flex items-center gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('game.index')"
                        class="rpg-wax-btn px-4 py-2 text-xs font-semibold uppercase"
                    >
                        Enter Game
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="rpg-btn px-4 py-2 text-xs font-semibold uppercase tracking-wider"
                        >
                            Log in
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="rpg-wax-btn px-4 py-2 text-xs font-semibold uppercase"
                        >
                            Register
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <main class="flex-1 flex items-center justify-center px-6 py-16">
            <div class="max-w-4xl w-full space-y-10 text-center">
                <div class="space-y-4">
                    <p class="font-mono text-xs uppercase tracking-[0.2em] text-rpg-gold-dim">
                        Tactical Turn-Based Combat
                    </p>
                    <h1 class="font-display text-4xl sm:text-6xl tracking-[0.08em] text-rpg-text uppercase">
                        Сталь, честь и контракт
                    </h1>
                    <p class="font-chronicle text-lg sm:text-xl text-rpg-muted max-w-2xl mx-auto leading-relaxed">
                        Приземлённые тактические дуэли и стычки на арене 5×3.
                        Пять зон доспеха, оружие разных школ, клановые печати и честный расчёт каждого удара.
                    </p>
                </div>

                <div class="flex justify-center gap-4">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('game.index')"
                        class="rpg-wax-btn px-8 py-3 text-sm font-semibold uppercase"
                    >
                        В игру
                    </Link>
                    <template v-else>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="rpg-wax-btn px-8 py-3 text-sm font-semibold uppercase"
                        >
                            Вступить в гильдию
                        </Link>
                        <Link
                            :href="route('login')"
                            class="rpg-btn px-8 py-3 text-sm font-semibold uppercase tracking-wider"
                        >
                            Войти
                        </Link>
                    </template>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-left pt-6">
                    <div class="rpg-panel p-5">
                        <div class="font-display text-xs tracking-widest uppercase text-rpg-gold mb-2">Арена 5×3</div>
                        <p class="text-xs text-rpg-muted leading-relaxed">
                            Одновременные раунды, выбор позиции и контроль дистанции в реальном времени.
                        </p>
                    </div>
                    <div class="rpg-panel p-5">
                        <div class="font-display text-xs tracking-widest uppercase text-rpg-gold mb-2">5 зон доспеха</div>
                        <p class="text-xs text-rpg-muted leading-relaxed">
                            Наноси удары и выставляй блоки по голове, торсу, рукам и ногам с учётом брони и пробития.
                        </p>
                    </div>
                    <div class="rpg-panel p-5">
                        <div class="font-display text-xs tracking-widest uppercase text-rpg-gold mb-2">10 слотов и печати</div>
                        <p class="text-xs text-rpg-muted leading-relaxed">
                            Комбинируй щит, кинжал, двуручные секиры и четыре клановые печати под свой билд.
                        </p>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
