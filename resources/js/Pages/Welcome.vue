<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: true },
    laravelVersion: { type: String, default: '' },
    phpVersion: { type: String, default: '' },
});
</script>

<template>
    <Head title="Selamat Datang" />

    <div class="relative min-h-screen overflow-hidden">
        <div class="pointer-events-none absolute -left-40 -top-40 h-[36rem] w-[36rem] rounded-full bg-violet-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-40 top-20 h-[32rem] w-[32rem] rounded-full bg-cyan-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute bottom-0 left-1/3 h-[28rem] w-[28rem] rounded-full bg-emerald-500/10 blur-3xl"></div>

        <div class="relative mx-auto flex min-h-screen max-w-7xl flex-col px-6">
            <header class="flex items-center justify-between py-7">
                <Link href="/" class="flex items-center gap-3">
                    <span class="gradient-btn flex h-10 w-10 items-center justify-center rounded-xl text-lg">💠</span>
                    <span>
                        <span class="gradient-text block font-extrabold leading-tight tracking-tight">KeuanganUMKM</span>
                        <span class="block text-[10px] uppercase tracking-[0.2em] text-slate-500">midnight ledger</span>
                    </span>
                </Link>

                <nav v-if="canLogin" class="flex items-center gap-2">
                    <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="gradient-btn rounded-lg px-4 py-2 text-sm font-semibold">
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link :href="route('login')" class="rounded-lg px-4 py-2 text-sm text-slate-300 transition hover:bg-white/5 hover:text-white">Masuk</Link>
                        <Link v-if="canRegister" :href="route('register')" class="gradient-btn rounded-lg px-4 py-2 text-sm font-semibold">Daftar</Link>
                    </template>
                </nav>
            </header>

            <main class="flex flex-1 flex-col justify-center py-10">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full border border-violet-400/30 bg-violet-500/10 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-violet-200">
                        <span class="ai-dot"></span> Didukung analisis AI
                    </span>

                    <h1 class="mt-6 text-4xl font-extrabold leading-[1.1] tracking-tight sm:text-6xl">
                        Keuangan usaha Anda,
                        <span class="gradient-text">lebih jelas & cerdas.</span>
                    </h1>

                    <p class="mt-6 max-w-2xl text-base leading-relaxed text-slate-400 sm:text-lg">
                        Catat pemasukan dan pengeluaran, pantau laba bersih secara real-time,
                        dan dapatkan rekomendasi otomatis dari asisten AI—semua dalam satu dashboard yang elegan.
                    </p>

                    <div class="mt-9 flex flex-wrap gap-3">
                        <Link v-if="canLogin" :href="$page.props.auth.user ? route('dashboard') : route('login')" class="gradient-btn rounded-xl px-6 py-3 text-sm font-semibold">
                            {{ $page.props.auth.user ? 'Buka Dashboard' : 'Mulai Sekarang' }} →
                        </Link>
                        <a href="#fitur" class="rounded-xl border border-white/10 px-6 py-3 text-sm font-semibold text-slate-300 transition hover:border-violet-400/40 hover:text-white">
                            Lihat fitur
                        </a>
                    </div>
                </div>

                <div id="fitur" class="mt-20 grid gap-5 md:grid-cols-3">
                    <div v-for="f in [
                        { icon: '✨', title: 'Analisis AI', desc: 'Ringkasan, temuan, dan rekomendasi otomatis dari pola transaksi Anda.', accent: 'text-violet-300' },
                        { icon: '📊', title: 'Laporan Laba-Rugi', desc: 'Pendapatan, HPP, beban operasional, dan margin dihitung otomatis.', accent: 'text-cyan-300' },
                        { icon: '⚡', title: 'Pencatatan Cepat', desc: 'Tambah transaksi dalam hitungan detik, lengkap dengan kategori.', accent: 'text-emerald-300' },
                    ]" :key="f.title" class="card card-hover p-6">
                        <div class="text-3xl">{{ f.icon }}</div>
                        <h2 class="mt-4 text-base font-semibold" :class="f.accent">{{ f.title }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-400">{{ f.desc }}</p>
                    </div>
                </div>
            </main>

            <footer class="border-t border-white/5 py-6 text-xs text-slate-500">
                © {{ new Date().getFullYear() }} KeuanganUMKM · Dibangun untuk UMKM Indonesia.
            </footer>
        </div>
    </div>
</template>
