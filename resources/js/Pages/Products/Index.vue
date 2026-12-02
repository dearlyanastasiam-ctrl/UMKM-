<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import { rupiah } from '@/utils/format';

const props = defineProps({ products: Object, filters: Object });
const f = reactive({ q: props.filters.q ?? '' });

const apply = () => router.get(route('products.index'), { q: f.q || undefined }, { preserveState: true });
const reset = () => { f.q = ''; apply(); };
const remove = (p) => confirm(`Hapus produk "${p.name}"?`) && router.delete(route('products.destroy', p.id), { preserveScroll: true });
const hpp = (p) => Number(p.cost_price) || Number(p.ingredients_total) || 0;
const profit = (p) => Number(p.price) - hpp(p);
</script>

<template>
    <Head title="Produk" />
    <AppLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="gradient-text text-3xl font-extrabold tracking-tight">Produk</h1>
                    <p class="mt-1 text-sm text-slate-500">Daftar produk/jasa yang dijual. Dipakai saat mencatat penjualan.</p>
                </div>
                <Link :href="route('products.create')" class="gradient-btn rounded-lg px-4 py-2 text-sm font-semibold">+ Tambah Produk</Link>
            </div>
        </template>

        <form class="card mb-6 flex flex-wrap items-end gap-3 p-5" @submit.prevent="apply">
            <div class="min-w-64 flex-1">
                <label class="mb-1 block text-xs text-slate-500">Cari nama atau SKU</label>
                <input v-model="f.q" type="text" placeholder="Mis. Mie Ayam Special" class="w-full px-3 py-2 text-sm" />
            </div>
            <button class="gradient-btn rounded-lg px-4 py-2 text-sm font-semibold">Cari</button>
            <button type="button" class="rounded-lg border border-white/10 px-4 py-2 text-sm text-slate-300" @click="reset">Reset</button>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-white/[0.03] text-left text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Nama</th><th>SKU</th><th>Harga Jual</th><th>HPP / Porsi</th><th>Laba / Porsi</th><th>Status</th><th class="px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!products.data.length">
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada produk. Tambahkan produk pertama Anda.</td>
                        </tr>
                        <tr v-for="p in products.data" :key="p.id" class="border-t border-white/5 hover:bg-white/[0.02]">
                            <td class="px-4 py-3">
                                <span class="font-semibold text-slate-100">{{ p.name }}</span>
                                <span v-if="p.description" class="block text-xs text-slate-500">{{ p.description }}</span>
                            </td>
                            <td class="text-slate-400">{{ p.sku || '–' }}</td>
                            <td class="font-medium text-emerald-300">{{ rupiah(p.price) }}</td>
                            <td>
                                <span v-if="hpp(p) > 0" class="font-medium text-rose-300">{{ rupiah(hpp(p)) }}</span>
                                <span v-else class="text-xs text-amber-300">Belum diisi</span>
                                <span v-if="p.ingredients_count" class="block text-[10px] text-slate-500">{{ p.ingredients_count }} bahan resep</span>
                            </td>
                            <td class="font-semibold" :class="profit(p) >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(profit(p)) }}</td>
                            <td>
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="p.is_active ? 'bg-emerald-400/10 text-emerald-300' : 'bg-white/5 text-slate-400'">
                                    {{ p.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="space-x-3 px-4 text-right">
                                <Link :href="route('products.edit', p.id)" class="text-violet-300 hover:underline">Ubah</Link>
                                <button class="text-rose-300 hover:underline" @click="remove(p)">Hapus</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="products.last_page > 1" class="mt-4 flex flex-wrap gap-1">
            <template v-for="l in products.links" :key="l.label">
                <Link v-if="l.url" :href="l.url" preserve-scroll class="rounded border border-white/10 px-3 py-1 text-sm"
                    :class="l.active ? 'gradient-btn' : 'text-slate-300'" v-html="l.label" />
                <span v-else class="rounded border border-white/5 px-3 py-1 text-sm text-slate-600" v-html="l.label" />
            </template>
        </div>
    </AppLayout>
</template>
