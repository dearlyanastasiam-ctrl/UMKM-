<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import AiInsight from '@/Components/AiInsight.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { reactive, computed } from 'vue';
import { rupiah, tanggal } from '@/utils/format';

const props = defineProps({ report: Object, filters: Object, owners: Array, business: String });
const isAdmin = computed(() => usePage().props.auth.user.role === 'admin');
const f = reactive({
    from: props.filters.from,
    to: props.filters.to,
    user_id: props.filters.user_id ?? '',
    period: props.filters.period ?? 'custom',
});

const periods = [
    { value: 'daily', label: 'Harian' },
    { value: 'weekly', label: 'Mingguan' },
    { value: 'monthly', label: 'Bulanan' },
    { value: 'custom', label: 'Kustom' },
];

const query = () => Object.fromEntries(Object.entries(f).filter(([, v]) => v !== ''));
const apply = () => router.get(route('reports.profit-loss'), query(), { preserveState: true });
const setPeriod = (p) => { f.period = p; if (p !== 'custom') { f.from = ''; f.to = ''; } apply(); };
const excelUrl = computed(() => route('reports.export-excel', query()));
const pdfUrl = computed(() => route('reports.export-pdf', query()));
const csvUrl = computed(() => route('reports.export', query()));
const print = () => window.print();

const r = computed(() => props.report);
const pct = (v, base = r.value.total_revenue) => (base > 0 ? ((v / base) * 100).toFixed(1) + '%' : '–');
const qty = (n) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(n ?? 0);

const totalProductRevenue = computed(() => (r.value.products ?? []).reduce((s, p) => s + p.revenue, 0));
const totalProductProfit = computed(() => (r.value.products ?? []).reduce((s, p) => s + p.profit, 0));
const totalPortions = computed(() => (r.value.products ?? []).reduce((s, p) => s + p.quantity_sold, 0));
</script>

<template>
    <Head title="Laporan Laba-Rugi" />
    <AppLayout>
        <!-- Filter & ekspor -->
        <div class="card mb-6 space-y-4 p-5 print:hidden">
            <div class="flex flex-wrap items-center gap-2">
                <span class="mr-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Periode</span>
                <button v-for="p in periods" :key="p.value" type="button"
                    class="rounded-lg px-3 py-1.5 text-sm transition"
                    :class="f.period === p.value ? 'gradient-btn font-semibold' : 'border border-white/10 text-slate-300 hover:bg-white/5'"
                    @click="setPeriod(p.value)">
                    {{ p.label }}
                </button>
            </div>

            <form class="flex flex-wrap items-end gap-3" @submit.prevent="apply">
                <div>
                    <label class="mb-1 block text-xs text-slate-500">Dari</label>
                    <input v-model="f.from" type="date" class="px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-500">Sampai</label>
                    <input v-model="f.to" type="date" class="px-3 py-2 text-sm" />
                </div>
                <div v-if="isAdmin">
                    <label class="mb-1 block text-xs text-slate-500">UMKM</label>
                    <select v-model="f.user_id" class="px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        <option v-for="o in owners" :key="o.id" :value="o.id">{{ o.business_name || o.name }}</option>
                    </select>
                </div>
                <button class="gradient-btn rounded-lg px-4 py-2 text-sm font-semibold">Tampilkan</button>
                <div class="ml-auto flex flex-wrap gap-2">
                    <a :href="pdfUrl" class="rounded-lg border border-rose-400/25 px-4 py-2 text-sm text-rose-200 hover:bg-rose-400/10">⬇ PDF</a>
                    <a :href="excelUrl" class="rounded-lg border border-emerald-400/25 px-4 py-2 text-sm text-emerald-200 hover:bg-emerald-400/10">⬇ Excel</a>
                    <a :href="csvUrl" class="rounded-lg border border-white/10 px-4 py-2 text-sm text-slate-300 hover:bg-white/5">⬇ CSV</a>
                    <button type="button" class="rounded-lg border border-white/10 px-4 py-2 text-sm text-slate-300 hover:bg-white/5" @click="print">🖨 Cetak</button>
                </div>
            </form>
        </div>

        <AiInsight
            class="mb-6"
            title="Analisis AI · Laporan Laba-Rugi"
            :context="{ type: 'report', period: f.period, from: f.from, to: f.to, user_id: f.user_id }"
        />

        <div class="report-sheet mx-auto max-w-6xl space-y-6">
            <!-- Judul laporan -->
            <div class="card p-8 print:border-0 print:shadow-none">
                <div class="text-center">
                    <h1 class="text-2xl font-bold uppercase tracking-wide">Laporan Laba Rugi</h1>
                    <p class="text-sm text-slate-400">{{ business }}</p>
                    <p class="text-sm text-slate-500">Periode {{ tanggal(r.from) }} – {{ tanggal(r.to) }}</p>
                </div>

                <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-xl border border-emerald-400/20 bg-emerald-400/5 p-4">
                        <p class="text-xs uppercase tracking-wider text-slate-500">Total Pendapatan</p>
                        <p class="mt-1 text-xl font-bold text-emerald-300">{{ rupiah(r.total_revenue) }}</p>
                    </div>
                    <div class="rounded-xl border border-rose-400/20 bg-rose-400/5 p-4">
                        <p class="text-xs uppercase tracking-wider text-slate-500">Total HPP</p>
                        <p class="mt-1 text-xl font-bold text-rose-300">{{ rupiah(r.total_cogs) }}</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                        <p class="text-xs uppercase tracking-wider text-slate-500">Laba Kotor</p>
                        <p class="mt-1 text-xl font-bold" :class="r.gross_profit >= 0 ? 'text-slate-100' : 'text-rose-300'">{{ rupiah(r.gross_profit) }}</p>
                    </div>
                    <div class="rounded-xl border border-rose-400/20 bg-rose-400/5 p-4">
                        <p class="text-xs uppercase tracking-wider text-slate-500">Total Beban Operasional</p>
                        <p class="mt-1 text-xl font-bold text-rose-300">{{ rupiah(r.total_opex) }}</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                        <p class="text-xs uppercase tracking-wider text-slate-500">Laba Bersih</p>
                        <p class="mt-1 text-xl font-bold" :class="r.net_profit >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(r.net_profit) }}</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.02] p-4">
                        <p class="text-xs uppercase tracking-wider text-slate-500">Margin Laba Bersih</p>
                        <p class="mt-1 text-xl font-bold">{{ r.net_margin }}%</p>
                    </div>
                </div>

                <div class="mt-8 overflow-x-auto">
                    <table class="w-full text-sm">
                        <tbody>
                            <tr class="bg-white/[0.04] font-semibold"><td colspan="3" class="px-2 py-1.5">PENDAPATAN</td></tr>
                            <tr v-for="x in r.revenues" :key="x.id">
                                <td class="px-2 py-1 pl-6">{{ x.name }}</td>
                                <td class="text-right text-slate-400">{{ pct(x.total) }}</td>
                                <td class="text-right">{{ rupiah(x.total) }}</td>
                            </tr>
                            <tr class="border-t font-semibold"><td class="px-2 py-1.5" colspan="2">Total Pendapatan</td><td class="text-right">{{ rupiah(r.total_revenue) }}</td></tr>

                            <tr class="bg-white/[0.04] font-semibold"><td colspan="3" class="px-2 py-1.5">HARGA POKOK PENJUALAN</td></tr>
                            <tr v-for="x in r.cogs" :key="x.id">
                                <td class="px-2 py-1 pl-6">{{ x.name }}</td>
                                <td class="text-right text-slate-400">{{ pct(x.total) }}</td>
                                <td class="text-right">({{ rupiah(x.total) }})</td>
                            </tr>
                            <tr class="border-t font-semibold"><td class="px-2 py-1.5" colspan="2">Total HPP</td><td class="text-right">({{ rupiah(r.total_cogs) }})</td></tr>

                            <tr class="border-y-2 border-white/20 bg-emerald-400/10 font-bold"><td class="px-2 py-2" colspan="2">LABA KOTOR</td><td class="text-right">{{ rupiah(r.gross_profit) }}</td></tr>

                            <tr class="bg-white/[0.04] font-semibold"><td colspan="3" class="px-2 py-1.5">BEBAN OPERASIONAL</td></tr>
                            <tr v-for="x in r.opex" :key="x.id">
                                <td class="px-2 py-1 pl-6">{{ x.name }}</td>
                                <td class="text-right text-slate-400">{{ pct(x.total) }}</td>
                                <td class="text-right">({{ rupiah(x.total) }})</td>
                            </tr>
                            <tr class="border-t font-semibold"><td class="px-2 py-1.5" colspan="2">Total Beban Operasional</td><td class="text-right">({{ rupiah(r.total_opex) }})</td></tr>

                            <tr class="border-y-2 border-white/20 text-base font-bold" :class="r.net_profit >= 0 ? 'bg-emerald-400/15' : 'bg-rose-400/15'">
                                <td class="px-2 py-3" colspan="2">{{ r.net_profit >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH' }}</td>
                                <td class="text-right">{{ rupiah(r.net_profit) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="mt-4 text-sm text-slate-400">
                    Margin laba bersih: <strong class="text-slate-100">{{ r.net_margin }}%</strong>
                    <span v-if="r.net_profit < 0" class="text-rose-300"> — usaha mengalami kerugian pada periode ini.</span>
                </p>
            </div>

            <!-- Rincian HPP per kategori -->
            <div v-if="r.cogs.length" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-slate-100">Rincian Harga Pokok Penjualan</h2>
                        <p class="text-sm text-slate-500">Setiap kategori dipisah, lengkap dengan item, satuan, jumlah, dan harga per satuan.</p>
                    </div>
                    <Link :href="route('transactions.create')" class="rounded-lg border border-white/10 px-3 py-1.5 text-xs text-slate-300 print:hidden">+ Tambah rincian pengeluaran</Link>
                </div>

                <section v-for="cat in r.cogs" :key="'hpp-'+cat.id" class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 px-5 py-4">
                        <div class="flex items-center gap-2">
                            <h3 class="font-semibold text-slate-100">{{ cat.name }}</h3>
                            <span class="rounded-full bg-amber-400/15 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-amber-200">HPP</span>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-slate-500">{{ pct(cat.total) }} dari pendapatan</p>
                            <p class="font-semibold text-rose-300">{{ rupiah(cat.total) }}</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-white/[0.03] text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-2.5">Item / Bahan</th>
                                    <th class="px-3 py-2.5 text-right">Jumlah</th>
                                    <th class="px-3 py-2.5">Satuan</th>
                                    <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                                    <th class="px-3 py-2.5 text-right">Subtotal (Biaya)</th>
                                    <th class="px-3 py-2.5 text-right">% Kategori</th>
                                    <th class="px-5 py-2.5 text-right">% Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, i) in cat.items" :key="i" class="border-t border-white/5">
                                    <td class="px-5 py-2.5">
                                        <span :class="item.has_detail ? 'text-slate-200' : 'italic text-slate-500'">{{ item.name }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right text-slate-300">{{ qty(item.quantity) }}</td>
                                    <td class="px-3 py-2.5 text-slate-400">{{ item.unit || '–' }}</td>
                                    <td class="px-3 py-2.5 text-right text-slate-300">{{ rupiah(item.unit_price) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium text-rose-300">{{ rupiah(item.subtotal) }}</td>
                                    <td class="px-3 py-2.5 text-right text-slate-400">{{ cat.total > 0 ? ((item.subtotal / cat.total) * 100).toFixed(1) + '%' : '–' }}</td>
                                    <td class="px-5 py-2.5 text-right text-slate-400">{{ pct(item.subtotal) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-white/10 bg-white/[0.02] font-semibold">
                                    <td class="px-5 py-3" colspan="4">Total {{ cat.name }}</td>
                                    <td class="px-3 py-3 text-right text-rose-300">{{ rupiah(cat.total) }}</td>
                                    <td class="px-3 py-3 text-right text-slate-400">100%</td>
                                    <td class="px-5 py-3 text-right text-slate-400">{{ pct(cat.total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <p v-if="!cat.has_detail" class="border-t border-white/5 px-5 py-2 text-xs text-amber-200/80">
                        Kategori ini belum punya rincian item. Saat mencatat transaksi, tambahkan rincian agar bahan dan harga per satuan tampil di sini.
                    </p>
                </section>
            </div>

            <!-- Rincian beban operasional per kategori -->
            <div v-if="r.opex.length" class="space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-100">Rincian Beban Operasional</h2>
                    <p class="text-sm text-slate-500">Dipisah per kategori agar terlihat pos mana yang paling menekan laba.</p>
                </div>

                <section v-for="cat in r.opex" :key="'opex-'+cat.id" class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 px-5 py-4">
                        <div class="flex items-center gap-2">
                            <h3 class="font-semibold text-slate-100">{{ cat.name }}</h3>
                            <span class="rounded-full bg-violet-400/15 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-violet-200">Beban</span>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-slate-500">{{ pct(cat.total) }} dari pendapatan</p>
                            <p class="font-semibold text-rose-300">{{ rupiah(cat.total) }}</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-white/[0.03] text-left text-xs uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-2.5">Item / Keterangan</th>
                                    <th class="px-3 py-2.5 text-right">Jumlah</th>
                                    <th class="px-3 py-2.5">Satuan</th>
                                    <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                                    <th class="px-3 py-2.5 text-right">Subtotal (Biaya)</th>
                                    <th class="px-3 py-2.5 text-right">% Kategori</th>
                                    <th class="px-5 py-2.5 text-right">% Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, i) in cat.items" :key="i" class="border-t border-white/5">
                                    <td class="px-5 py-2.5">
                                        <span :class="item.has_detail ? 'text-slate-200' : 'italic text-slate-500'">{{ item.name }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right text-slate-300">{{ qty(item.quantity) }}</td>
                                    <td class="px-3 py-2.5 text-slate-400">{{ item.unit || '–' }}</td>
                                    <td class="px-3 py-2.5 text-right text-slate-300">{{ rupiah(item.unit_price) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium text-rose-300">{{ rupiah(item.subtotal) }}</td>
                                    <td class="px-3 py-2.5 text-right text-slate-400">{{ cat.total > 0 ? ((item.subtotal / cat.total) * 100).toFixed(1) + '%' : '–' }}</td>
                                    <td class="px-5 py-2.5 text-right text-slate-400">{{ pct(item.subtotal) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-white/10 bg-white/[0.02] font-semibold">
                                    <td class="px-5 py-3" colspan="4">Total {{ cat.name }}</td>
                                    <td class="px-3 py-3 text-right text-rose-300">{{ rupiah(cat.total) }}</td>
                                    <td class="px-3 py-3 text-right text-slate-400">100%</td>
                                    <td class="px-5 py-3 text-right text-slate-400">{{ pct(cat.total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <p v-if="!cat.has_detail" class="border-t border-white/5 px-5 py-2 text-xs text-amber-200/80">
                        Kategori ini belum punya rincian item. Tambahkan rincian saat mencatat transaksi agar tampil lebih detail.
                    </p>
                </section>
            </div>

            <!-- Analisis laba per produk / per porsi -->
            <div class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-slate-100">Laba per Produk / per Porsi</h2>
                        <p class="text-sm text-slate-500">HPP per porsi dihitung dari resep bahan di menu Produk, lalu dibandingkan dengan harga jual dan jumlah porsi terjual.</p>
                    </div>
                    <Link :href="route('products.index')" class="rounded-lg border border-white/10 px-3 py-1.5 text-xs text-slate-300 print:hidden">Atur resep &amp; HPP produk</Link>
                </div>

                <div v-if="!r.products.length" class="card p-6 text-sm text-slate-500">
                    Belum ada penjualan produk pada periode ini. Catat penjualan per produk agar laba per porsi muncul.
                </div>

                <template v-else>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="card p-4">
                            <p class="text-xs uppercase tracking-wider text-slate-500">Total Porsi Terjual</p>
                            <p class="mt-1 text-xl font-bold text-slate-100">{{ qty(totalPortions) }} porsi</p>
                        </div>
                        <div class="card p-4">
                            <p class="text-xs uppercase tracking-wider text-slate-500">Omzet Produk</p>
                            <p class="mt-1 text-xl font-bold text-emerald-300">{{ rupiah(totalProductRevenue) }}</p>
                        </div>
                        <div class="card p-4">
                            <p class="text-xs uppercase tracking-wider text-slate-500">Laba Kotor Produk</p>
                            <p class="mt-1 text-xl font-bold" :class="totalProductProfit >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(totalProductProfit) }}</p>
                        </div>
                    </div>

                    <p v-if="!r.has_product_costs" class="rounded-xl border border-amber-400/25 bg-amber-400/10 px-4 py-3 text-sm text-amber-200">
                        Sebagian produk belum punya HPP per porsi. Isi resep bahan atau HPP manual di menu Produk supaya laba per porsi akurat.
                    </p>

                    <section v-for="p in r.products" :key="p.product_id || p.name" class="card overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 px-5 py-4">
                            <div>
                                <h3 class="font-semibold text-slate-100">{{ p.name }}</h3>
                                <p class="text-xs text-slate-500">{{ qty(p.quantity_sold) }} porsi terjual · margin {{ p.margin_percent }}%</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-4 text-right">
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-slate-500">Harga / porsi</p>
                                    <p class="text-sm font-semibold text-slate-200">{{ rupiah(p.price_per_portion) }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-slate-500">HPP / porsi</p>
                                    <p class="text-sm font-semibold" :class="p.cost_ready ? 'text-rose-300' : 'text-amber-300'">
                                        {{ p.cost_ready ? rupiah(p.cost_per_portion) : 'Belum diisi' }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-slate-500">Laba / porsi</p>
                                    <p class="text-sm font-bold" :class="p.profit_per_portion >= 0 ? 'text-emerald-300' : 'text-rose-300'">
                                        {{ p.cost_ready ? rupiah(p.profit_per_portion) : '–' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-white/[0.03] text-left text-xs uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="px-5 py-2.5">Produk</th>
                                        <th class="px-3 py-2.5 text-right">Porsi</th>
                                        <th class="px-3 py-2.5 text-right">Omzet</th>
                                        <th class="px-3 py-2.5 text-right">Total HPP</th>
                                        <th class="px-3 py-2.5 text-right">Laba</th>
                                        <th class="px-5 py-2.5 text-right">Margin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="border-t border-white/5">
                                        <td class="px-5 py-2.5 text-slate-200">{{ p.name }}</td>
                                        <td class="px-3 py-2.5 text-right text-slate-300">{{ qty(p.quantity_sold) }}</td>
                                        <td class="px-3 py-2.5 text-right text-slate-300">{{ rupiah(p.revenue) }}</td>
                                        <td class="px-3 py-2.5 text-right text-rose-300">{{ rupiah(p.total_cost) }}</td>
                                        <td class="px-3 py-2.5 text-right font-semibold" :class="p.profit >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(p.profit) }}</td>
                                        <td class="px-5 py-2.5 text-right text-slate-300">{{ p.margin_percent }}%</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <details class="border-t border-white/5">
                            <summary class="cursor-pointer px-5 py-4 text-sm font-semibold text-violet-200">Lihat rincian per hari ({{ p.daily.length }} hari)</summary>
                            <div class="overflow-x-auto px-5 pb-5">
                                <table class="w-full text-sm">
                                    <thead class="text-left text-xs uppercase tracking-wider text-slate-500">
                                        <tr>
                                            <th class="py-2">Tanggal</th>
                                            <th class="py-2 text-right">Porsi Habis</th>
                                            <th class="py-2 text-right">Harga / Porsi</th>
                                            <th class="py-2 text-right">Omzet</th>
                                            <th class="py-2 text-right">HPP</th>
                                            <th class="py-2 text-right">Laba</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="d in p.daily" :key="d.date" class="border-t border-white/5">
                                            <td class="py-2 text-slate-400">{{ tanggal(d.date) }}</td>
                                            <td class="py-2 text-right text-slate-300">{{ qty(d.quantity) }}</td>
                                            <td class="py-2 text-right text-slate-300">{{ rupiah(d.price_per_portion) }}</td>
                                            <td class="py-2 text-right text-slate-300">{{ rupiah(d.revenue) }}</td>
                                            <td class="py-2 text-right text-rose-300">{{ rupiah(d.total_cost) }}</td>
                                            <td class="py-2 text-right font-semibold" :class="d.profit >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(d.profit) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    </section>
                </template>
            </div>

            <!-- Rekap harian semua produk -->
            <section v-if="r.daily_totals.length" class="card overflow-hidden">
                <div class="border-b border-white/10 px-5 py-4">
                    <h2 class="text-lg font-bold text-slate-100">Rekap Penjualan Harian</h2>
                    <p class="text-sm text-slate-500">Total porsi yang habis, omzet, HPP, dan laba setiap hari.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-white/[0.03] text-left text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-2.5">Tanggal</th>
                                <th class="px-3 py-2.5 text-right">Porsi Terjual</th>
                                <th class="px-3 py-2.5 text-right">Omzet</th>
                                <th class="px-3 py-2.5 text-right">Total HPP</th>
                                <th class="px-5 py-2.5 text-right">Laba</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="d in r.daily_totals" :key="d.date" class="border-t border-white/5">
                                <td class="px-5 py-2.5 text-slate-400">{{ tanggal(d.date) }}</td>
                                <td class="px-3 py-2.5 text-right text-slate-300">{{ qty(d.quantity) }}</td>
                                <td class="px-3 py-2.5 text-right text-slate-300">{{ rupiah(d.revenue) }}</td>
                                <td class="px-3 py-2.5 text-right text-rose-300">{{ rupiah(d.total_cost) }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold" :class="d.profit >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(d.profit) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-white/10 bg-white/[0.02] font-semibold">
                                <td class="px-5 py-3">Total</td>
                                <td class="px-3 py-3 text-right">{{ qty(totalPortions) }}</td>
                                <td class="px-3 py-3 text-right">{{ rupiah(totalProductRevenue) }}</td>
                                <td class="px-3 py-3 text-right text-rose-300">{{ rupiah(totalProductRevenue - totalProductProfit) }}</td>
                                <td class="px-5 py-3 text-right" :class="totalProductProfit >= 0 ? 'text-emerald-300' : 'text-rose-300'">{{ rupiah(totalProductProfit) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
