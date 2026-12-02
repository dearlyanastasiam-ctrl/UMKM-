<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    context: { type: Object, required: true },
    title: { type: String, default: 'Asisten Analisis AI' },
});

const loading = ref(false);
const result = ref(null);
const error = ref('');

const sourceLabel = computed(() => ({
    openai: 'OpenAI',
    gemini: 'Gemini AI',
    local: 'Analisis lokal',
}[result.value?.source] ?? ''));

const generated = computed(() => {
    if (!result.value?.generated_at) return '';
    return new Date(result.value.generated_at).toLocaleString('id-ID', {
        day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit',
    });
});

const analyze = async () => {
    loading.value = true;
    error.value = '';
    result.value = null;
    try {
        const { data } = await window.axios.post(route('ai.analyze'), props.context);
        result.value = data;
    } catch (e) {
        error.value = e.response?.data?.message ?? 'Analisis gagal. Periksa koneksi lalu coba lagi.';
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <section class="ai-card p-5 sm:p-6 print:hidden">
        <div class="relative z-10 flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="float-slow flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-violet-400/30 bg-violet-500/15 text-xl">
                    ✨
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-semibold tracking-tight">{{ title }}</h2>
                        <span v-if="sourceLabel" class="rounded-full border border-violet-400/30 bg-violet-500/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-violet-200">
                            {{ sourceLabel }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-400">
                        Ringkasan, temuan, rekomendasi, dan strategi bulan depan dari data keuangan Anda.
                    </p>
                </div>
            </div>

            <button
                type="button"
                class="gradient-btn rounded-lg px-4 py-2 text-xs font-semibold uppercase tracking-wider"
                :disabled="loading"
                @click="analyze"
            >
                {{ loading ? 'Menganalisis…' : result ? 'Analisis ulang' : 'Analisis sekarang' }}
            </button>
        </div>

        <div v-if="loading" class="relative z-10 mt-5 space-y-3">
            <div class="shimmer h-4 w-3/4 rounded"></div>
            <div class="shimmer h-3 w-full rounded"></div>
            <div class="shimmer h-3 w-5/6 rounded"></div>
            <div class="grid gap-3 sm:grid-cols-3">
                <div v-for="i in 3" :key="i" class="shimmer h-20 rounded-lg"></div>
            </div>
            <p class="flex items-center gap-2 text-xs text-slate-400">
                <span class="ai-dot animate-pulse"></span> AI sedang membaca pola transaksi…
            </p>
        </div>

        <div v-else-if="error" class="relative z-10 mt-5 rounded-lg border border-rose-400/25 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">
            ⚠️ {{ error }}
        </div>

        <div v-else-if="result" class="relative z-10 mt-5 space-y-4">
            <p class="text-sm leading-relaxed text-slate-200">{{ result.ringkasan }}</p>

            <div v-if="result.notice" class="rounded-lg border border-amber-400/25 bg-amber-400/10 px-3 py-2 text-xs text-amber-200">
                {{ result.notice }}
            </div>

            <div class="grid gap-3 md:grid-cols-3">
                <div class="rounded-xl border border-white/5 bg-white/[0.03] p-4">
                    <h3 class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-cyan-300">
                        🔍 Temuan
                    </h3>
                    <ul v-if="result.temuan?.length" class="space-y-2 text-xs leading-relaxed text-slate-300">
                        <li v-for="(item, i) in result.temuan" :key="i" class="flex gap-2">
                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-cyan-400"></span>
                            <span>{{ item }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-xs text-slate-500">Tidak ada temuan khusus.</p>
                </div>

                <div class="rounded-xl border border-white/5 bg-white/[0.03] p-4">
                    <h3 class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-emerald-300">
                        💡 Rekomendasi
                    </h3>
                    <ul v-if="result.rekomendasi?.length" class="space-y-2 text-xs leading-relaxed text-slate-300">
                        <li v-for="(item, i) in result.rekomendasi" :key="i" class="flex gap-2">
                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400"></span>
                            <span>{{ item }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-xs text-slate-500">Lanjutkan pola yang sudah baik.</p>
                </div>

                <div class="rounded-xl border border-white/5 bg-white/[0.03] p-4">
                    <h3 class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-rose-300">
                        ⚠️ Perlu perhatian
                    </h3>
                    <ul v-if="result.peringatan?.length" class="space-y-2 text-xs leading-relaxed text-slate-300">
                        <li v-for="(item, i) in result.peringatan" :key="i" class="flex gap-2">
                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-rose-400"></span>
                            <span>{{ item }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-xs text-slate-500">Tidak ada peringatan.</p>
                </div>
            </div>

            <div class="rounded-xl border border-violet-400/20 bg-violet-500/[0.07] p-4">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-violet-200">
                        🎯 Strategi Bulan Depan
                    </h3>
                    <span v-if="result.fokus" class="rounded-full border border-violet-400/30 bg-violet-500/15 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-violet-100">
                        {{ result.fokus }}
                    </span>
                </div>
                <p v-if="result.dasar_strategi" class="mb-3 rounded-lg border border-white/5 bg-white/[0.03] px-3 py-2 text-[11px] leading-relaxed text-slate-300">
                    {{ result.dasar_strategi }}
                </p>
                <ol v-if="result.strategi_bulan_depan?.length" class="space-y-2.5">
                    <li
                        v-for="(item, i) in result.strategi_bulan_depan"
                        :key="i"
                        class="flex gap-3 text-xs leading-relaxed text-slate-200"
                    >
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-violet-500/20 text-[10px] font-bold text-violet-200">
                            {{ i + 1 }}
                        </span>
                        <span>{{ item }}</span>
                    </li>
                </ol>
                <p v-else class="text-xs text-slate-500">
                    Strategi belum tersedia. Coba analisis ulang setelah transaksi bulan depan dicatat.
                </p>
            </div>

            <p v-if="generated" class="text-[10px] uppercase tracking-wider text-slate-500">
                Dibuat {{ generated }}<span v-if="result.model"> · {{ result.model }}</span>
            </p>
        </div>

        <div v-else class="relative z-10 mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-400">
            <span class="flex items-center gap-2"><span class="ai-dot"></span> Siap menganalisis</span>
            <span>Margin • tren • biaya • target • strategi bulan depan</span>
        </div>
    </section>
</template>
