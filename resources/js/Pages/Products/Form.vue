<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { rupiah } from '@/utils/format';

const props = defineProps({ product: Object });
const p = props.product;
const editing = !!p;

const blankIngredient = () => ({ name: '', unit: 'kg', quantity: '', unit_price: '' });

const form = useForm({
    name: p?.name ?? '',
    sku: p?.sku ?? '',
    price: p?.price ?? '',
    cost_price: p?.cost_price ?? '',
    description: p?.description ?? '',
    is_active: p?.is_active ?? true,
    ingredients: p?.ingredients?.length
        ? p.ingredients.map((i) => ({ name: i.name, unit: i.unit ?? 'pcs', quantity: i.quantity, unit_price: i.unit_price }))
        : [],
});

const units = ['kg', 'gram', 'liter', 'ml', 'pcs', 'ikat', 'bungkus', 'pack', 'tabung', 'orang', 'bulan', 'porsi', 'kali'];

const validIngredients = computed(() =>
    form.ingredients
        .filter((i) => String(i.name).trim() !== '' && Number(i.quantity) > 0 && Number(i.unit_price) >= 0)
        .map((i) => ({
            name: String(i.name).trim(),
            unit: i.unit || 'pcs',
            quantity: Number(i.quantity),
            unit_price: Number(i.unit_price) || 0,
        })),
);
const recipeTotal = computed(() => validIngredients.value.reduce((sum, i) => sum + Math.round(i.quantity * i.unit_price), 0));
const hasRecipe = computed(() => validIngredients.value.length > 0);
const hpp = computed(() => (hasRecipe.value ? recipeTotal.value : Number(form.cost_price) || 0));
const price = computed(() => Number(form.price) || 0);
const profitPerPortion = computed(() => price.value - hpp.value);
const margin = computed(() => (price.value > 0 ? Math.round((profitPerPortion.value / price.value) * 1000) / 10 : 0));

watch(recipeTotal, (total) => {
    if (hasRecipe.value) form.cost_price = total;
});

const tambahBahan = () => form.ingredients.push(blankIngredient());
const hapusBahan = (index) => form.ingredients.splice(index, 1);
const subtotal = (item) => Math.round((Number(item.quantity) || 0) * (Number(item.unit_price) || 0));

const submit = () => {
    form.transform((data) => ({
        ...data,
        cost_price: hasRecipe.value ? recipeTotal.value : (Number(data.cost_price) || 0),
        ingredients: hasRecipe.value ? validIngredients.value : [],
    }));

    return editing
        ? form.put(route('products.update', p.id))
        : form.post(route('products.store'));
};
</script>

<template>
    <Head :title="editing ? 'Ubah Produk' : 'Tambah Produk'" />
    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('products.index')" class="rounded-lg border border-white/10 px-3 py-2 text-sm text-slate-300">← Kembali</Link>
                <h1 class="gradient-text text-3xl font-extrabold tracking-tight">{{ editing ? 'Ubah Produk' : 'Tambah Produk' }}</h1>
            </div>
        </template>

        <form class="card max-w-4xl space-y-6 p-6" @submit.prevent="submit">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-300">Nama produk <span class="text-rose-300">*</span></label>
                <input v-model="form.name" type="text" placeholder="Mis. Mie Ayam Special" class="w-full px-3 py-2.5 text-sm" />
                <p v-if="form.errors.name" class="mt-1 text-xs text-rose-300">{{ form.errors.name }}</p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">SKU (opsional)</label>
                    <input v-model="form.sku" type="text" placeholder="MIE-01" class="w-full px-3 py-2.5 text-sm" />
                    <p v-if="form.errors.sku" class="mt-1 text-xs text-rose-300">{{ form.errors.sku }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">Harga jual / porsi (Rp) <span class="text-rose-300">*</span></label>
                    <input v-model="form.price" type="number" min="0" step="1" placeholder="18000" class="w-full px-3 py-2.5 text-sm" />
                    <p v-if="form.errors.price" class="mt-1 text-xs text-rose-300">{{ form.errors.price }}</p>
                </div>
            </div>

            <!-- Resep / bahan per porsi -->
            <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-200">Resep / bahan per porsi (disarankan)</h2>
                        <p class="text-xs text-slate-500">Isi bahan satu per satu, mis. Cabai · 0,01 kg · Rp 45.000/kg. Sistem menghitung HPP per porsi.</p>
                    </div>
                    <button type="button" class="rounded-lg border border-violet-400/30 px-3 py-1.5 text-xs text-violet-200" @click="tambahBahan">+ Tambah bahan</button>
                </div>

                <p v-if="!form.ingredients.length" class="rounded-lg border border-dashed border-white/10 px-3 py-4 text-center text-xs text-slate-500">
                    Belum ada resep. Tanpa resep, isi HPP manual di bawah agar laba per porsi bisa dihitung.
                </p>

                <div v-else class="space-y-3">
                    <div v-for="(item, i) in form.ingredients" :key="i" class="grid items-start gap-3 rounded-xl border border-white/5 bg-white/[0.02] p-3 sm:grid-cols-[2fr_1fr_1fr_1.2fr_auto]">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Nama bahan</label>
                            <input v-model="item.name" type="text" placeholder="Cabai merah" class="w-full px-3 py-2 text-sm" />
                            <p v-if="form.errors[`ingredients.${i}.name`]" class="mt-1 text-xs text-rose-300">{{ form.errors[`ingredients.${i}.name`] }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Jumlah / porsi</label>
                            <input v-model.number="item.quantity" type="number" min="0.001" step="0.001" placeholder="0.01" class="w-full px-3 py-2 text-sm" />
                            <p v-if="form.errors[`ingredients.${i}.quantity`]" class="mt-1 text-xs text-rose-300">{{ form.errors[`ingredients.${i}.quantity`] }}</p>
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
                            <p v-if="form.errors[`ingredients.${i}.unit_price`]" class="mt-1 text-xs text-rose-300">{{ form.errors[`ingredients.${i}.unit_price`] }}</p>
                        </div>
                        <button type="button" class="mt-5 rounded-lg border border-rose-400/20 px-3 py-2 text-xs text-rose-300" @click="hapusBahan(i)">Hapus</button>
                        <p class="text-xs text-slate-500 sm:col-span-5">
                            Biaya bahan ini: <span class="font-semibold text-slate-200">{{ rupiah(subtotal(item)) }}</span> per porsi
                        </p>
                    </div>
                </div>
                <p v-if="form.errors.ingredients" class="mt-2 text-xs text-rose-300">{{ form.errors.ingredients }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-300">HPP manual per porsi (Rp)</label>
                    <input :value="hasRecipe ? recipeTotal : form.cost_price" :readonly="hasRecipe" type="number" min="0" step="1"
                        class="w-full px-3 py-2.5 text-sm" :class="hasRecipe ? 'cursor-not-allowed opacity-70' : ''"
                        placeholder="6000" @input="!hasRecipe && (form.cost_price = $event.target.value)" />
                    <p v-if="hasRecipe" class="mt-1 text-xs text-emerald-300">Otomatis dari resep: {{ rupiah(recipeTotal) }} per porsi.</p>
                    <p v-else class="mt-1 text-xs text-slate-500">Dipakai jika resep bahan belum diisi.</p>
                    <p v-if="form.errors.cost_price" class="mt-1 text-xs text-rose-300">{{ form.errors.cost_price }}</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                    <p class="text-xs uppercase tracking-wider text-slate-500">Simulasi laba per porsi</p>
                    <dl class="mt-2 space-y-1 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-400">Harga jual</dt><dd class="font-medium text-slate-200">{{ rupiah(price) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">HPP</dt><dd class="font-medium text-rose-300">{{ rupiah(hpp) }}</dd></div>
                        <div class="flex justify-between border-t border-white/10 pt-1"><dt class="text-slate-300">Laba / porsi</dt><dd class="font-bold" :class="profitPerPortion >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(profitPerPortion) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-400">Margin</dt><dd class="font-medium text-slate-200">{{ margin }}%</dd></div>
                    </dl>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-300">Keterangan (opsional)</label>
                <input v-model="form.description" type="text" placeholder="Porsi regular, topping ayam" class="w-full px-3 py-2.5 text-sm" />
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-300">
                <input v-model="form.is_active" type="checkbox" class="h-4 w-4" />
                Produk aktif (bisa dipilih saat catat penjualan)
            </label>

            <div class="flex gap-3 border-t border-white/5 pt-5">
                <button class="gradient-btn rounded-lg px-5 py-2.5 text-sm font-semibold" :disabled="form.processing">
                    {{ editing ? 'Simpan Perubahan' : 'Simpan Produk' }}
                </button>
                <Link :href="route('products.index')" class="rounded-lg border border-white/10 px-5 py-2.5 text-sm text-slate-300">Batal</Link>
            </div>
        </form>
    </AppLayout>
</template>
