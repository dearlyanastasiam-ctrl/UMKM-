<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { rupiah } from '@/utils/format';

const props = defineProps({ sale: Object, products: Array });
const s = props.sale;
const editing = !!s;

const blankItem = () => ({ product_id: '', quantity: 1, unit_price: '' });
const form = useForm({
    date: s?.date ?? new Date().toISOString().slice(0, 10),
    buyer: s?.buyer ?? '',
    items: s?.items?.length ? s.items.map((i) => ({
        product_id: i.product_id ?? '',
        quantity: i.quantity,
        unit_price: i.unit_price,
    })) : [blankItem()],
});

const productMap = computed(() => Object.fromEntries(props.products.map((p) => [p.id, p])));
const total = computed(() => form.items.reduce((sum, i) => sum + (Number(i.quantity) || 0) * (Number(i.unit_price) || 0), 0));

const costOf = (productId) => {
    const p = productMap.value[productId];
    if (!p) return 0;
    return Number(p.cost_price) || Number(p.ingredients_total) || 0;
};
const itemCost = (item) => costOf(item.product_id) * (Number(item.quantity) || 0);
const totalCost = computed(() => form.items.reduce((sum, i) => sum + itemCost(i), 0));
const totalProfit = computed(() => total.value - totalCost.value);
const hasEstimatedCost = computed(() => form.items.some((i) => i.product_id && costOf(i.product_id) > 0));

const pilihProduk = (item) => {
    const p = productMap.value[item.product_id];
    if (p) item.unit_price = p.price;
};
const tambahBaris = () => form.items.push(blankItem());
const hapusBaris = (index) => { if (form.items.length > 1) form.items.splice(index, 1); };
const err = (key) => form.errors[key];

const submit = () => editing
    ? form.put(route('sales.update', s.id))
    : form.post(route('sales.store'));
</script>

<template>
    <Head :title="editing ? 'Ubah Penjualan' : 'Catat Penjualan'" />
    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('sales.index')" class="rounded-lg border border-white/10 px-3 py-2 text-sm text-slate-300">← Kembali</Link>
                <h1 class="gradient-text text-3xl font-extrabold tracking-tight">{{ editing ? 'Ubah Penjualan' : 'Catat Penjualan' }}</h1>
            </div>
        </template>

        <form class="card max-w-4xl space-y-6 p-6" @submit.prevent="submit">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Tanggal <span class="text-rose-300">*</span></label>
                    <input v-model="form.date" type="date" class="w-full px-3 py-2.5 text-sm" />
                    <p v-if="err('date')" class="mt-1 text-xs text-rose-300">{{ err('date') }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Nama pembeli (opsional)</label>
                    <input v-model="form.buyer" type="text" placeholder="Mis. Pelanggan tetap" class="w-full px-3 py-2.5 text-sm" />
                    <p v-if="err('buyer')" class="mt-1 text-xs text-rose-300">{{ err('buyer') }}</p>
                </div>
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-200">Item penjualan</h2>
                    <button type="button" class="rounded-lg border border-violet-400/30 px-3 py-1.5 text-xs text-violet-200" @click="tambahBaris">+ Tambah item</button>
                </div>

                <div class="space-y-3">
                    <div v-for="(item, i) in form.items" :key="i" class="grid items-start gap-3 rounded-xl border border-white/5 bg-white/[0.02] p-3 sm:grid-cols-[2fr_1fr_1fr_auto]">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Produk</label>
                            <select v-model="item.product_id" class="w-full px-3 py-2 text-sm" @change="pilihProduk(item)">
                                <option value="">Pilih produk</option>
                                <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}{{ p.sku ? ' · ' + p.sku : '' }}</option>
                            </select>
                            <p v-if="err(`items.${i}.product_id`)" class="mt-1 text-xs text-rose-300">{{ err(`items.${i}.product_id`) }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Jumlah</label>
                            <input v-model.number="item.quantity" type="number" min="1" class="w-full px-3 py-2 text-sm" />
                            <p v-if="err(`items.${i}.quantity`)" class="mt-1 text-xs text-rose-300">{{ err(`items.${i}.quantity`) }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Harga jual (Rp)</label>
                            <input v-model.number="item.unit_price" type="number" min="1" class="w-full px-3 py-2 text-sm" />
                            <p v-if="err(`items.${i}.unit_price`)" class="mt-1 text-xs text-rose-300">{{ err(`items.${i}.unit_price`) }}</p>
                        </div>
                        <button type="button" class="mt-5 rounded-lg border border-rose-400/20 px-3 py-2 text-xs text-rose-300 disabled:opacity-40" :disabled="form.items.length === 1" @click="hapusBaris(i)">Hapus</button>
                        <p class="text-xs text-slate-500 sm:col-span-4">
                            Subtotal: <span class="font-semibold text-slate-200">{{ rupiah((Number(item.quantity) || 0) * (Number(item.unit_price) || 0)) }}</span>
                            <template v-if="item.product_id && costOf(item.product_id) > 0">
                                · HPP: <span class="text-rose-300">{{ rupiah(itemCost(item)) }}</span>
                                · Laba: <span :class="((Number(item.quantity) || 0) * (Number(item.unit_price) || 0)) - itemCost(item) >= 0 ? 'text-emerald-300' : 'text-rose-300'">
                                    {{ rupiah(((Number(item.quantity) || 0) * (Number(item.unit_price) || 0)) - itemCost(item)) }}
                                </span>
                            </template>
                        </p>
                    </div>
                </div>
                <p v-if="err('items')" class="mt-2 text-xs text-rose-300">{{ err('items') }}</p>
            </div>

            <div class="flex items-center justify-between rounded-xl border border-emerald-400/20 bg-emerald-400/[0.06] px-5 py-4">
                <span class="text-sm font-semibold text-slate-300">Total Penjualan</span>
                <span class="text-2xl font-extrabold text-emerald-300">{{ rupiah(total) }}</span>
            </div>

            <div v-if="hasEstimatedCost" class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-rose-400/20 bg-rose-400/[0.06] px-5 py-3">
                    <p class="text-xs uppercase tracking-wider text-slate-500">Estimasi HPP (dari resep)</p>
                    <p class="mt-1 text-lg font-bold text-rose-300">{{ rupiah(totalCost) }}</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.02] px-5 py-3">
                    <p class="text-xs uppercase tracking-wider text-slate-500">Estimasi Laba Kotor</p>
                    <p class="mt-1 text-lg font-bold" :class="totalProfit >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(totalProfit) }}</p>
                </div>
            </div>
            <p class="text-xs text-slate-500">Total dihitung ulang oleh sistem saat disimpan, lalu dicatat sebagai pemasukan otomatis. Estimasi HPP memakai resep/HPP produk dan tidak mengurangi pemasukan transaksi.</p>

            <div class="flex gap-3 border-t border-white/5 pt-5">
                <button class="gradient-btn rounded-lg px-5 py-2.5 text-sm font-semibold" :disabled="form.processing">
                    {{ editing ? 'Simpan Perubahan' : 'Simpan Penjualan' }}
                </button>
                <Link :href="route('sales.index')" class="rounded-lg border border-white/10 px-5 py-2.5 text-sm text-slate-300">Batal</Link>
            </div>
        </form>
    </AppLayout>
</template>
