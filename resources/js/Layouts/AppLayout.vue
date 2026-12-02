<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash?.success);
const open = ref(false);

const mainLinks = computed(() => [
    { label: 'Dashboard', href: route('dashboard'), pattern: 'dashboard', icon: '◧' },
    { label: 'Transaksi', href: route('transactions.index'), pattern: 'transactions.*', icon: '🧾' },
    { label: 'Penjualan', href: route('sales.index'), pattern: 'sales.*', icon: '💰' },
    { label: 'Produk', href: route('products.index'), pattern: 'products.*', icon: '📦' },
    { label: 'Laba-Rugi', href: route('reports.profit-loss'), pattern: 'reports.*', icon: '📈' },
]);

const adminLinks = computed(() => user.value?.role === 'admin' ? [
    { label: 'Kategori', href: route('categories.index'), pattern: 'categories.*', icon: '🗂' },
    { label: 'Pengguna', href: route('users.index'), pattern: 'users.*', icon: '👥' },
] : []);

const initials = computed(() =>
    (user.value?.name ?? '?').split(' ').map((s) => s[0]).slice(0, 2).join('').toUpperCase(),
);
</script>

<template>
    <div class="min-h-screen">
        <!-- Sidebar permanen (desktop) -->
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-white/5 bg-[#0a1120]/95 backdrop-blur-xl lg:flex print:hidden">
            <Link :href="route('dashboard')" class="flex items-center gap-3 border-b border-white/5 px-6 py-6">
                <span class="gradient-btn flex h-10 w-10 items-center justify-center rounded-xl text-lg shadow-lg">💠</span>
                <span>
                    <span class="gradient-text block text-base font-extrabold leading-tight tracking-tight">KeuanganUMKM</span>
                    <span class="block text-[10px] uppercase tracking-[0.2em] text-slate-500">midnight ledger</span>
                </span>
            </Link>

            <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-6">
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-600">Menu utama</p>
                    <div class="space-y-1">
                        <Link
                            v-for="l in mainLinks"
                            :key="l.label"
                            :href="l.href"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                            :class="route().current(l.pattern)
                                ? 'bg-violet-500/15 text-violet-200 shadow-inner shadow-violet-500/10'
                                : 'text-slate-400 hover:bg-white/5 hover:text-slate-100'"
                        >
                            <span class="w-5 text-center text-base">{{ l.icon }}</span>
                            {{ l.label }}
                        </Link>
                    </div>
                </div>

                <div v-if="adminLinks.length">
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-600">Pengaturan</p>
                    <div class="space-y-1">
                        <Link
                            v-for="l in adminLinks"
                            :key="l.label"
                            :href="l.href"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                            :class="route().current(l.pattern)
                                ? 'bg-violet-500/15 text-violet-200'
                                : 'text-slate-400 hover:bg-white/5 hover:text-slate-100'"
                        >
                            <span class="w-5 text-center text-base">{{ l.icon }}</span>
                            {{ l.label }}
                        </Link>
                    </div>
                </div>
            </nav>

            <div class="border-t border-white/5 p-4">
                <Link :href="route('profile.edit')" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-white/5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border border-violet-400/30 bg-violet-500/15 text-[11px] font-bold text-violet-200">
                        {{ initials }}
                    </span>
                    <span class="min-w-0 leading-tight">
                        <span class="block truncate text-xs font-semibold text-slate-200">{{ user.name }}</span>
                        <span class="block text-[10px] uppercase tracking-wider text-slate-500">{{ user.role === 'admin' ? 'Admin' : 'Pemilik' }}</span>
                    </span>
                </Link>
                <Link :href="route('logout')" method="post" as="button" class="mt-2 w-full rounded-lg border border-white/10 px-3 py-2 text-xs text-slate-400 transition hover:border-rose-400/40 hover:text-rose-200">
                    Keluar
                </Link>
            </div>
        </aside>

        <!-- Drawer mobile -->
        <div v-if="open" class="fixed inset-0 z-40 bg-black/70 lg:hidden print:hidden" @click="open = false"></div>
        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-white/10 bg-[#0a1120] transition-transform lg:hidden print:hidden"
            :class="open ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex items-center justify-between border-b border-white/5 px-5 py-5">
                <span class="gradient-text font-extrabold">KeuanganUMKM</span>
                <button class="rounded-lg border border-white/10 px-2.5 py-1.5 text-slate-300" @click="open = false" aria-label="Tutup menu">✕</button>
            </div>
            <nav class="flex-1 space-y-5 overflow-y-auto px-4 py-5">
                <div>
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-600">Menu utama</p>
                    <Link v-for="l in mainLinks" :key="l.label" :href="l.href" @click="open = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm"
                        :class="route().current(l.pattern) ? 'bg-violet-500/15 text-violet-200' : 'text-slate-400'">
                        <span class="w-5 text-center">{{ l.icon }}</span>{{ l.label }}
                    </Link>
                </div>
                <div v-if="adminLinks.length">
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-600">Pengaturan</p>
                    <Link v-for="l in adminLinks" :key="l.label" :href="l.href" @click="open = false"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm"
                        :class="route().current(l.pattern) ? 'bg-violet-500/15 text-violet-200' : 'text-slate-400'">
                        <span class="w-5 text-center">{{ l.icon }}</span>{{ l.label }}
                    </Link>
                </div>
            </nav>
            <div class="space-y-1 border-t border-white/5 p-4">
                <Link :href="route('profile.edit')" class="block rounded-lg px-3 py-2 text-sm text-slate-300" @click="open = false">⚙️ Profil</Link>
                <Link :href="route('logout')" method="post" as="button" class="w-full rounded-lg px-3 py-2 text-left text-sm text-rose-300">Keluar</Link>
            </div>
        </aside>

        <div class="lg:pl-64">
            <!-- Bar atas mobile -->
            <div class="sticky top-0 z-30 flex items-center justify-between border-b border-white/5 bg-[#0a1120]/90 px-4 py-3 backdrop-blur-xl lg:hidden print:hidden">
                <button class="rounded-lg border border-white/10 p-2 text-slate-300" @click="open = true" aria-label="Buka menu">☰</button>
                <span class="gradient-text font-bold">KeuanganUMKM</span>
                <Link :href="route('profile.edit')" class="flex h-8 w-8 items-center justify-center rounded-full border border-violet-400/30 bg-violet-500/15 text-[10px] font-bold text-violet-200">
                    {{ initials }}
                </Link>
            </div>

            <header v-if="$slots.header" class="px-4 pt-7 sm:px-6 lg:px-8">
                <slot name="header" />
            </header>

            <div v-if="flash" class="mx-4 mt-5 rounded-lg border border-emerald-400/25 bg-emerald-400/10 px-4 py-2.5 text-sm text-emerald-200 print:hidden sm:mx-6 lg:mx-8">
                ✅ {{ flash }}
            </div>

            <main class="px-4 py-7 sm:px-6 lg:px-8">
                <slot />
            </main>
        </div>
    </div>
</template>
