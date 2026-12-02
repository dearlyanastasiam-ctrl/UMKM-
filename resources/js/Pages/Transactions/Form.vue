<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { rupiah } from '@/utils/format';

const props = defineProps({ transaction: Object, categories: Array });
const t = props.transaction;

const blankItem = () => ({ name: '', unit: 'kg', quantity: '', unit_price: '' });

const form = useForm({
    type: t?.type ?? 'income',
    category_id: t?.category_id ?? '',
    date: t?.date ?? new Date().toISOString().slice(0, 10),
    amount: t?.amount ?? '',
    description: t?.description ?? '',
    items: t?.items?.length
        ? t.items.map((i) => ({ name: i.name, unit: i.unit ?? 'pcs', quantity: i.quantity, unit_price: i.unit_price }))
        : [],
});

const options = computed(() => props.categories.filter((c) => c.type === form.type));
const isExpense = computed(() => form.type === 'expense');
const units = ['kg', 'gram', 'liter', 'ml', 'pcs', 'ikat', 'bungkus', 'pack', 'tabung', 'orang', 'bulan', 'porsi', 'kali'];

const validItems = computed(() =>
    form.items
        .filter((i) => String(i.name).trim() !== '' && Number(i.quantity) > 0 && Number(i.unit_price) >= 0)
        .map((i) => ({
            name: String(i.name).trim(),
            unit: i.unit || 'pcs',
            quantity: Number(i.quantity),
            unit_price: Number(i.unit_price) || 0,
        })),
);
const itemsTotal = computed(() => validItems.value.reduce((sum, i) => sum + Math.round(i.quantity * i.unit_price), 0));
const hasItems = computed(() => isExpense.value && validItems.value.length > 0);
const displayAmount = computed(() => (hasItems.value ? itemsTotal.value : form.amount));

watch(() => form.type, () => {
    if (!options.value.some((c) => c.id === form.category_id)) form.category_id = '';
});
watch(itemsTotal, (total) => {
    if (hasItems.value) form.amount = total;
});

const tambahItem = () => form.items.push(blankItem());
const hapusItem = (index) => form.items.splice(index, 1);
const subtotal = (item) => Math.round((Number(item.quantity) || 0) * (Number(item.unit_price) || 0));

const submit = () => {
    form.transform((data) => ({
        ...data,
        amount: hasItems.value ? itemsTotal.value : data.amount,
        items: hasItems.value ? validItems.value : [],
    }));

    return t ? form.put(route('transactions.update', t.id)) : form.post(route('transactions.store'));
};
</script>

<template>
    <Head :title="t ? 'Ubah Transaksi' : 'Catat Transaksi'" />
    <AppLayout>
        <template #header><h1 class="gradient-text text-3xl font-extrabold tracking-tight">{{ t ? 'Ubah Transaksi' : 'Catat Transaksi' }}</h1></template>

        <form class="card max-w-3xl space-y-5 p-6" @submit.prevent="submit">
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="rounded-md border px-3 py-2 text-sm font-medium"
                    :class="form.type === 'income' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : ''" @click="form.type = 'income'">Pemasukan</button>
                <button type="button" class="rounded-md border px-3 py-2 text-sm font-medium"
                    :class="form.type === 'expense' ? 'border-rose-500 bg-rose-50 text-rose-700' : ''" @click="form.type = 'expense'">Pengeluaran</button>
            </div>

            <div>
                <label class="text-sm font-medium">Kategori</label>
                <select v-model="form.category_id" class="mt-1 w-full rounded-md border-slate-300">
                    <option value="" disabled>Pilih kategori</option>
                    <option v-for="c in options" :key="c.id" :value="c.id">{{ c.name }}{{ c.is_hpp ? ' · HPP' : '' }}</option>
                </select>
                <p v-if="form.errors.category_id" class="mt-1 text-sm text-rose-600">{{ form.errors.category_id }}</p>
            </div>

            <div>
                <label class="text-sm font-medium">Tanggal</label>
                <input v-model="form.date" type="date" class="mt-1 w-full rounded-md border-slate-300" />
                <p v-if="form.errors.date" class="mt-1 text-sm text-rose-600">{{ form.errors.date }}</p>
            </div>

            <!-- Rincian item khusus pengeluaran -->
            <div v-if="isExpense" class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-200">Rincian pengeluaran (disarankan)</h2>
                        <p class="text-xs text-slate-500">Isi bahan/pos satu per satu, mis. Cabai · 1 kg · Rp 45.000. Rincian ini yang tampil di laporan.</p>
                    </div>
                    <button type="button" class="rounded-lg border border-violet-400/30 px-3 py-1.5 text-xs text-violet-200" @click="tambahItem">+ Tambah item</button>
                </div>

                <p v-if="!form.items.length" class="rounded-lg border border-dashed border-white/10 px-3 py-4 text-center text-xs text-slate-500">
                    Belum ada rincian. Klik “Tambah item” agar laporan laba-rugi lebih detail.
                </p>

                <div v-else class="space-y-3">
                    <div v-for="(item, i) in form.items" :key="i" class="grid items-start gap-3 rounded-xl border border-white/5 bg-white/[0.02] p-3 sm:grid-cols-[2fr_1fr_1fr_1.2fr_auto]">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Nama item / bahan</label>
                            <input v-model="item.name" type="text" placeholder="Cabai merah" class="w-full px-3 py-2 text-sm" />
                            <p v-if="form.errors[`items.${i}.name`]" class="mt-1 text-xs text-rose-300">{{ form.errors[`items.${i}.name`] }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Jumlah</label>
                            <input v-model.number="item.quantity" type="number" min="0.001" step="0.001" placeholder="1" class="w-full px-3 py-2 text-sm" />
                            <p v-if="form.errors[`items.${i}.quantity`]" class="mt-1 text-xs text-rose-300">{{ form.errors[`items.${i}.quantity`] }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Satuan</label>
                            <select v-model="item.unit" class="w-full px-3 py-2 text-sm">
                                <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Harga / satuan (Rp)</label>
                            <input v-model.number="item.unit_price" type="number" min="0" step="1" placeholder="45000" class="w-full px-3 py-2 text-sm" />
                            <p v-if="form.errors[`items.${i}.unit_price`]" class="mt-1 text-xs text-rose-300">{{ form.errors[`items.${i}.unit_price`] }}</p>
                        </div>
                        <button type="button" class="mt-5 rounded-lg border border-rose-400/20 px-3 py-2 text-xs text-rose-300" @click="hapusItem(i)">Hapus</button>
                        <p class="text-xs text-slate-500 sm:col-span-5">
                            Subtotal: <span class="font-semibold text-slate-200">{{ rupiah(subtotal(item)) }}</span>
                        </p>
                    </div>
                </div>
                <p v-if="form.errors.items" class="mt-2 text-xs text-rose-300">{{ form.errors.items }}</p>
            </div>

            <div>
                <label class="text-sm font-medium">Jumlah (Rp)</label>
                <input :value="displayAmount" :readonly="hasItems" type="number" min="1" class="mt-1 w-full rounded-md border-slate-300"
                    :class="hasItems ? 'cursor-not-allowed opacity-70' : ''"
                    placeholder="contoh: 250000" @input="!hasItems && (form.amount = $event.target.value)" />
                <p v-if="hasItems" class="mt-1 text-xs text-emerald-300">Total dihitung otomatis dari rincian di atas: {{ rupiah(itemsTotal) }}</p>
                <p v-else-if="form.amount" class="mt-1 text-xs text-slate-500">{{ rupiah(form.amount) }}</p>
                <p v-if="form.errors.amount" class="mt-1 text-sm text-rose-600">{{ form.errors.amount }}</p>
            </div>

            <div>
                <label class="text-sm font-medium">Keterangan</label>
                <input v-model="form.description" type="text" class="mt-1 w-full rounded-md border-slate-300" placeholder="opsional" />
            </div>

            <div class="flex gap-2">
                <button :disabled="form.processing" class="gradient-btn rounded-lg px-4 py-2 text-sm font-semibold">Simpan</button>
                <Link :href="route('transactions.index')" class="rounded-md border px-4 py-2 text-sm">Batal</Link>
            </div>
        </form>
    </AppLayout>
</template>
