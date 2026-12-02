<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import { rupiah, tanggal } from '@/utils/format';

const props = defineProps({ sales: Object, filters: Object });
const isAdmin = computed(() => usePage().props.auth.user.role === 'admin');
const f = reactive({ q: props.filters.q ?? '', from: props.filters.from ?? '', to: props.filters.to ?? '' });

const apply = () => router.get(route('sales.index'), Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '')), { preserveState: true });
const reset = () => { Object.keys(f).forEach((k) => (f[k] = '')); apply(); };
const remove = (s) => confirm('Hapus penjualan ini? Transaksi pemasukannya juga akan dihapus.') && router.delete(route('sales.destroy', s.id), { preserveScroll: true });
</script>

<template>
    <Head title="Penjualan" />
    <AppLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="gradient-text text-3xl font-extrabold tracking-tight">Penjualan</h1>
                    <p class="mt-1 text-sm text-slate-500">Catat penjualan per produk; pemasukan otomatis masuk laporan laba-rugi.</p>
                </div>
                <Link :href="route('sales.create')" class="gradient-btn rounded-lg px-4 py-2 text-sm font-semibold">+ Catat Penjualan</Link>
            </div>
        </template>

        <form class="card mb-6 grid gap-3 p-5 sm:grid-cols-4" @submit.prevent="apply">
            <input v-model="f.q" type="text" placeholder="Cari produk atau pembeli" class="px-3 py-2 text-sm" />
            <input v-model="f.from" type="date" class="px-3 py-2 text-sm" />
            <input v-model="f.to" type="date" class="px-3 py-2 text-sm" />
            <div class="flex gap-2">
                <button class="gradient-btn flex-1 rounded-lg px-3 py-2 text-sm font-semibold">Filter</button>
                <button type="button" class="rounded-lg border border-white/10 px-3 py-2 text-sm text-slate-300" @click="reset">Reset</button>
            </div>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-white/[0.03] text-left text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th><th>Produk</th><th>Pembeli</th>
                            <th v-if="isAdmin">Pemilik</th><th class="text-right">Total</th><th class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!sales.data.length">
                            <td :colspan="isAdmin ? 6 : 5" class="px-4 py-8 text-center text-slate-500">Belum ada penjualan tercatat.</td>
                        </tr>
                        <tr v-for="s in sales.data" :key="s.id" class="border-t border-white/5 hover:bg-white/[0.02]">
                            <td class="px-4 py-3 text-slate-400">{{ tanggal(s.date) }}</td>
                            <td class="max-w-xs truncate text-slate-200">{{ s.ringkasan }}</td>
                            <td class="text-slate-400">{{ s.buyer || '–' }}</td>
                            <td v-if="isAdmin" class="text-slate-400">{{ s.owner }}</td>
                            <td class="text-right font-semibold text-emerald-300">{{ rupiah(s.total_amount) }}</td>
                            <td class="space-x-3 px-4 text-right">
                                <Link :href="route('sales.edit', s.id)" class="text-violet-300 hover:underline">Ubah</Link>
                                <button class="text-rose-300 hover:underline" @click="remove(s)">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="sales.last_page > 1" class="mt-4 flex flex-wrap gap-1">
            <template v-for="l in sales.links" :key="l.label">
                <Link v-if="l.url" :href="l.url" preserve-scroll class="rounded border border-white/10 px-3 py-1 text-sm"
                    :class="l.active ? 'gradient-btn' : 'text-slate-300'" v-html="l.label" />
                <span v-else class="rounded border border-white/5 px-3 py-1 text-sm text-slate-600" v-html="l.label" />
            </template>
        </div>
    </AppLayout>
</template>
