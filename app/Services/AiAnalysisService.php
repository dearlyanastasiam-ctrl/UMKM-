<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Mengubah ringkasan keuangan menjadi insight Bahasa Indonesia.
 *
 * Provider bisa dipilih lewat AI_PROVIDER di .env:
 * - openai  → gpt-4o-mini (butuh kredit)
 * - gemini  → gemini-3.5-flash-lite (punya kuota gratis)
 *
 * Jika provider gagal / belum dikonfigurasi, service tetap mengembalikan
 * analisis lokal supaya fitur tidak mati.
 */
class AiAnalysisService
{
    public function analyze(array $context): array
    {
        // Hitung dulu fakta & angka strategi supaya AI tidak mengarang target.
        $brief = $this->strategyBrief($context);
        $context['strategi_terhitung'] = $brief;

        $result = config('services.ai.provider') === 'gemini'
            ? $this->analyzeGemini($context)
            : $this->analyzeOpenAi($context);

        $result['fokus'] = $this->fokus($context);
        $result['dasar_strategi'] = $this->dasarStrategi($brief);

        return $result;
    }

    private function fokus(array $context): string
    {
        $profit = (int) ($context['report']['net_profit'] ?? 0);

        if ($profit < 0) {
            return 'Balik untung';
        }

        if ($profit > 0) {
            return 'Naikkan laba';
        }

        return 'Mulai cuan';
    }

    /**
     * Angka-angka ini dihitung server-side, lalu disisipkan ke prompt AI.
     * Tujuannya agar strategi selalu terkait langsung dengan kondisi keuangan
     * sebenarnya (bukan saran generik).
     */
    private function strategyBrief(array $context): array
    {
        $report = $context['report'] ?? [];
        $revenue = max(0, (int) ($report['total_revenue'] ?? 0));
        $expense = max(0, (int) ($report['total_expense'] ?? 0));
        $cogs = max(0, (int) ($report['total_cogs'] ?? 0));
        $contributionMargin = $revenue > 0 ? max(0, ($revenue - $cogs) / $revenue) : 0;
        $profit = (int) ($report['net_profit'] ?? ($revenue - $expense));
        $target = max(0, (int) ($context['target'] ?? 0));
        $top = $context['top_expenses'][0] ?? null;
        $topName = (string) ($top['name'] ?? 'biaya terbesar');
        $topTotal = max(0, (int) ($top['total'] ?? 0));

        $brief = [
            'mode' => $profit < 0 ? 'rugi' : 'untung',
            'pendapatan' => $revenue,
            'pendapatan_label' => $this->rp($revenue),
            'pengeluaran' => $expense,
            'pengeluaran_label' => $this->rp($expense),
            'laba_bersih' => $profit,
            'laba_bersih_label' => $this->rp($profit),
            'margin_persen' => $revenue > 0 ? round($profit / $revenue * 100, 1) : 0,
            'margin_kontribusi_persen' => round($contributionMargin * 100, 1),
            'target_laba' => $target,
            'target_laba_label' => $this->rp($target),
            'biaya_terbesar' => [
                'nama' => $topName,
                'total' => $topTotal,
                'total_label' => $this->rp($topTotal),
                'penghematan_10_persen' => (int) round($topTotal * 0.1),
            ],
        ];

        if ($profit < 0) {
            $gap = abs($profit);
            $half = (int) round($gap / 2);
            $salesNeeded = $contributionMargin > 0 ? (int) ceil($gap / $contributionMargin) : 0;
            $salesPct = $revenue > 0 && $salesNeeded > 0 ? round($salesNeeded / $revenue * 100, 1) : 0;
            $costPct = $expense > 0 ? round($gap / $expense * 100, 1) : 0;
            $halfSalesNeeded = $contributionMargin > 0 ? (int) ceil($half / $contributionMargin) : 0;
            $halfSalesPct = $revenue > 0 && $halfSalesNeeded > 0 ? round($halfSalesNeeded / $revenue * 100, 1) : 0;
            $halfCostPct = $expense > 0 ? round($half / $expense * 100, 1) : 0;
            $labaImpas = max($target, 500000);
            $salesToTarget = $contributionMargin > 0
                ? (int) ceil(($gap + $labaImpas) / $contributionMargin)
                : 0;

            $brief['hitung_rugi'] = [
                'selisih_rugi' => $gap,
                'selisih_rugi_label' => $this->rp($gap),
                'bisa_dikejar_dari_penjualan' => $contributionMargin > 0,
                'tambah_penjualan_untuk_impas' => $salesNeeded,
                'tambah_penjualan_untuk_impas_label' => $this->rp($salesNeeded),
                'kenaikan_penjualan_persentase' => $salesPct,
                'penghematan_biaya_untuk_impas' => $gap,
                'penghematan_biaya_untuk_impas_label' => $this->rp($gap),
                'penghematan_biaya_persentase' => $costPct,
                'kombinasi_50_50' => [
                    'tambah_penjualan' => $halfSalesNeeded,
                    'tambah_penjualan_label' => $this->rp($halfSalesNeeded),
                    'kenaikan_penjualan_persentase' => $halfSalesPct,
                    'penghematan_biaya' => $half,
                    'penghematan_biaya_label' => $this->rp($half),
                    'penghematan_biaya_persentase' => $halfCostPct,
                ],
                'perlu_kombinasi' => $contributionMargin <= 0 || $salesPct > 20 || $costPct > 20,
                'target_laba_bulan_depan' => $labaImpas,
                'target_laba_bulan_depan_label' => $this->rp($labaImpas),
                'tambah_penjualan_ke_target' => $salesToTarget,
                'tambah_penjualan_ke_target_label' => $this->rp($salesToTarget),
            ];
        } else {
            $nextTarget = $target > $profit
                ? $target
                : max((int) round($profit * 1.1), $profit + 500000);
            $priceGain = (int) round($revenue * 0.05);
            $costGain = (int) round($expense * 0.05);
            $salesGain = (int) round($revenue * 0.1 * $contributionMargin);

            $brief['hitung_untung'] = [
                'laba_saat_ini' => $profit,
                'laba_saat_ini_label' => $this->rp($profit),
                'target_berikutnya' => $nextTarget,
                'target_berikutnya_label' => $this->rp($nextTarget),
                'selisih_target' => max(0, $nextTarget - $profit),
                'selisih_target_label' => $this->rp(max(0, $nextTarget - $profit)),
                'kenaikan_harga_5_persen' => ['tambah_laba' => $priceGain, 'tambah_laba_label' => $this->rp($priceGain), 'laba_baru' => $profit + $priceGain, 'laba_baru_label' => $this->rp($profit + $priceGain)],
                'penghematan_biaya_5_persen' => ['tambah_laba' => $costGain, 'tambah_laba_label' => $this->rp($costGain), 'laba_baru' => $profit + $costGain, 'laba_baru_label' => $this->rp($profit + $costGain)],
                'tambah_penjualan_10_persen' => ['tambah_laba' => $salesGain, 'tambah_laba_label' => $this->rp($salesGain), 'laba_baru' => $profit + $salesGain, 'laba_baru_label' => $this->rp($profit + $salesGain)],
            ];
        }

        return $brief;
    }

    private function dasarStrategi(array $brief): string
    {
        if ($brief['mode'] === 'rugi') {
            $h = $brief['hitung_rugi'];

            $basis = 'Dasar hitung: rugi '.$h['selisih_rugi_label'].' · ';

            if (! $h['bisa_dikejar_dari_penjualan']) {
                return $basis.'margin kontribusi belum positif, jadi volume penjualan saja belum dapat menutup rugi · target laba '
                    .$h['target_laba_bulan_depan_label'].'.';
            }

            if ($h['perlu_kombinasi']) {
                $combo = $h['kombinasi_50_50'];
                $basis .= 'kombinasi +'.$this->pct($combo['kenaikan_penjualan_persentase']).' penjualan & -'
                    .$this->pct($combo['penghematan_biaya_persentase']).' biaya · ';
            } else {
                $basis .= 'perlu +'.$this->pct($h['kenaikan_penjualan_persentase']).' penjualan atau -'
                    .$this->pct($h['penghematan_biaya_persentase']).' biaya · ';
            }

            return $basis.'target laba '.$h['target_laba_bulan_depan_label'].'.';
        }

        $h = $brief['hitung_untung'];

        return 'Dasar hitung: laba '.$h['laba_saat_ini_label'].' · target berikutnya '
            .$h['target_berikutnya_label'].' · +5% harga = +'.$h['kenaikan_harga_5_persen']['tambah_laba_label']
            .' · hemat 5% biaya = +'.$h['penghematan_biaya_5_persen']['tambah_laba_label'].'.';
    }

    private function analyzeOpenAi(array $context): array
    {
        $key = (string) config('services.openai.key');

        if ($key === '') {
            return $this->fallback($context, 'OPENAI_API_KEY belum diisi. Menampilkan analisis otomatis lokal.');
        }

        try {
            $url = rtrim((string) config('services.openai.base_url'), '/').'/chat/completions';
            $model = config('services.openai.model', 'gpt-4o-mini');

            $response = Http::withToken($key)
                ->timeout(45)
                ->post($url, [
                    'model' => $model,
                    'temperature' => 0.4,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $this->systemPrompt()],
                        ['role' => 'user', 'content' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)],
                    ],
                ]);

            if ($response->failed()) {
                $message = $response->json('error.message') ?: 'HTTP '.$response->status();

                return $this->fallback($context, 'OpenAI gagal: '.$message);
            }

            return $this->normalize(
                (string) $response->json('choices.0.message.content', ''),
                'openai',
                $model,
            );
        } catch (Throwable $e) {
            return $this->fallback($context, 'Gagal menghubungi OpenAI: '.$e->getMessage());
        }
    }

    private function analyzeGemini(array $context): array
    {
        $key = (string) config('services.gemini.key');

        if ($key === '') {
            return $this->fallback($context, 'GEMINI_API_KEY belum diisi. Isi di file .env lalu jalankan php artisan optimize:clear.');
        }

        try {
            $model = config('services.gemini.model', 'gemini-3.5-flash-lite');
            $url = rtrim((string) config('services.gemini.base_url'), '/').'/interactions';

            $response = Http::withHeaders([
                'x-goog-api-key' => $key,
                'Api-Revision' => '2026-05-20',
            ])->timeout(60)->post($url, [
                'model' => $model,
                'store' => false,
                'input' => $this->systemPrompt()."\n\nData keuangan:\n"
                    .json_encode($context, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'response_format' => [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                    'schema' => $this->jsonSchema(),
                ],
            ]);

            if ($response->failed()) {
                $message = $response->json('error.message') ?: 'HTTP '.$response->status();

                return $this->fallback($context, 'Gemini gagal: '.$message);
            }

            return $this->normalize(
                $this->geminiText($response->json('steps', [])),
                'gemini',
                $model,
            );
        } catch (Throwable $e) {
            return $this->fallback($context, 'Gagal menghubungi Gemini: '.$e->getMessage());
        }
    }

    private function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'ringkasan' => ['type' => 'string', 'description' => 'Ringkasan singkat maksimal 2 kalimat.'],
                'temuan' => ['type' => 'array', 'items' => ['type' => 'string']],
                'rekomendasi' => ['type' => 'array', 'items' => ['type' => 'string']],
                'peringatan' => ['type' => 'array', 'items' => ['type' => 'string']],
                'strategi_bulan_depan' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'description' => '3 langkah konkret untuk bulan depan, disesuaikan dengan kondisi rugi/untung.',
                ],
            ],
            'required' => ['ringkasan', 'temuan', 'rekomendasi', 'peringatan', 'strategi_bulan_depan'],
        ];
    }

    private function geminiText(mixed $steps): string
    {
        if (! is_array($steps)) {
            return '';
        }

        foreach ($steps as $step) {
            if (($step['type'] ?? null) !== 'model_output' || ! is_array($step['content'] ?? null)) {
                continue;
            }

            foreach ($step['content'] as $part) {
                if (($part['type'] ?? null) === 'text' && is_string($part['text'] ?? null)) {
                    return $part['text'];
                }
            }
        }

        return '';
    }

    private function normalize(string $raw, string $source, ?string $model): array
    {
        $decoded = json_decode($this->cleanJson($raw), true);

        if (! is_array($decoded)) {
            $decoded = ['ringkasan' => $raw];
        }

        return [
            'source' => $source,
            'model' => $model,
            'ringkasan' => $this->text($decoded['ringkasan'] ?? ''),
            'temuan' => $this->items($decoded['temuan'] ?? []),
            'rekomendasi' => $this->items($decoded['rekomendasi'] ?? []),
            'peringatan' => $this->items($decoded['peringatan'] ?? []),
            'strategi_bulan_depan' => $this->items($decoded['strategi_bulan_depan'] ?? []),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function systemPrompt(): string
    {
        return 'Kamu adalah analis keuangan UMKM Indonesia yang ringkas dan praktis. '
            .'Balas HANYA dengan JSON valid (tanpa markdown) menggunakan kunci persis ini: '
            .'ringkasan (string, maksimal 2 kalimat), temuan (array maksimal 3 string), '
            .'rekomendasi (array maksimal 3 string), peringatan (array maksimal 2 string), '
            .'strategi_bulan_depan (array tepat 3 string berisi langkah konkret dan terukur untuk bulan depan). '
            .'WAJIB gunakan angka dari objek strategi_terhitung yang sudah dihitung sistem; jangan mengarang angka/target lain. '
            .'Setiap strategi harus menyebut angka Rupiah dan/atau persentase serta dampaknya terhadap laba. '
            .'Jika strategi_terhitung.mode = rugi: strategi WAJIB menutup selisih rugi lewat tambah penjualan dan/atau '
            .'penghematan biaya, lalu menargetkan laba positif sesuai target_laba_bulan_depan. '
            .'Gunakan margin kontribusi untuk menghitung omzet tambahan; jangan menyamakan omzet dengan laba. '
            .'Jika hitung_rugi.bisa_dikejar_dari_penjualan = false, jangan mengandalkan tambahan volume; '
            .'prioritaskan perbaikan harga jual/HPP dan pengendalian biaya. '
            .'Jika hitung_rugi.perlu_kombinasi = true, utamakan angka kombinasi_50_50 (bukan menaikkan penjualan saja) '
            .'supaya tetap realistis, dan sebutkan kedua angka tersebut. '
            .'Jika perbandingan.persentase_pendapatan negatif, sebutkan penurunan terhadap periode pembanding yang sama '
            .'dan berikan langkah untuk memulihkan penjualan berdasarkan produk_terlaris dan biaya terbesar. '
            .'Jika strategi_terhitung.mode = untung: strategi WAJIB menaikkan laba dari laba_saat_ini menuju '
            .'target_berikutnya memakai kenaikan harga, penghematan biaya, atau tambah volume yang sudah dihitung. '
            .'Gunakan Bahasa Indonesia, sebutkan angka dalam Rupiah, dan fokus pada margin, biaya terbesar, serta target laba.';
    }

    private function cleanJson(string $raw): string
    {
        $raw = trim($raw);
        $raw = preg_replace('/^```(?:json)?\s*/i', '', $raw) ?? $raw;

        return trim(preg_replace('/\s*```$/', '', $raw) ?? $raw);
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function items(mixed $value): array
    {
        if (is_string($value)) {
            $value = preg_split('/\R+/', $value) ?: [];
        }

        if (! is_array($value)) {
            return [];
        }

        return collect($value)
            ->map(fn ($v) => is_array($v) ? ($v['text'] ?? $v['label'] ?? '') : (string) $v)
            ->map(fn ($v) => trim((string) $v, " \t\n\r\0\x0B-•*"))
            ->filter()
            ->take(4)
            ->values()
            ->all();
    }

    private function fallback(array $context, string $notice): array
    {
        $report = $context['report'] ?? [];
        $revenue = (int) ($report['total_revenue'] ?? 0);
        $expense = (int) ($report['total_expense'] ?? 0);
        $profit = (int) ($report['net_profit'] ?? 0);
        $margin = (float) ($report['net_margin'] ?? 0);
        $top = $context['top_expenses'][0] ?? null;
        $brief = $context['strategi_terhitung'] ?? $this->strategyBrief($context);

        $findings = [];
        $recommendations = [];
        $warnings = [];
        $strategies = [];

        if ($revenue === 0 && $expense === 0) {
            $findings[] = 'Belum ada transaksi pada periode ini.';
            $recommendations[] = 'Catat pemasukan dan pengeluaran harian agar analisis lebih akurat.';
            $strategies = [
                'Catat semua pemasukan dan pengeluaran harian mulai bulan depan.',
                'Tetapkan target laba kecil yang realistis, misalnya Rp 500.000.',
                'Sisihkan 10% pendapatan sebagai dana cadangan usaha.',
            ];

            $comparison = $context['perbandingan'] ?? [];
            $previousComparableRevenue = (int) ($comparison['pendapatan_lalu'] ?? 0);
            $incomeChange = $comparison['persentase_pendapatan'] ?? null;

            if ($previousComparableRevenue > 0 && is_numeric($incomeChange)) {
                $change = (float) $incomeChange;
                $findings[] = 'Pendapatan periode ini '.$this->rp(0).' turun '.abs($change)
                    .'% dibanding periode yang sama sebelumnya ('.($comparison['periode_lalu'] ?? 'bulan lalu').').';
                $recommendations[] = 'Periksa transaksi yang belum tercatat dan hubungi kembali pelanggan lama untuk memulihkan penjualan.';
            }
        } else {
            $findings[] = 'Pemasukan '.$this->rp($revenue).', pengeluaran '.$this->rp($expense).', laba bersih '.$this->rp($profit).'.';

            if ($margin < 10) {
                $warnings[] = 'Margin laba bersih '.$margin.'% tergolong tipis.';
                $recommendations[] = 'Tinjau harga jual atau tekan biaya operasional terbesar.';
            }

            if ($profit < 0) {
                $warnings[] = 'Usaha mengalami rugi pada periode ini.';
                $recommendations[] = 'Periksa harga jual dan HPP tiap produk; dorong produk bermargin positif dan kendalikan biaya terbesar.';
            }

            $comparison = $context['perbandingan'] ?? [];
            $currentComparableRevenue = (int) ($comparison['pendapatan_ini'] ?? 0);
            $previousComparableRevenue = (int) ($comparison['pendapatan_lalu'] ?? 0);
            $incomeChange = $comparison['persentase_pendapatan'] ?? null;

            if ($previousComparableRevenue > 0 && is_numeric($incomeChange)) {
                $change = (float) $incomeChange;
                $findings[] = 'Pendapatan periode ini '.$this->rp($currentComparableRevenue).' '
                    .($change >= 0 ? 'naik ' : 'turun ').abs($change).'% dibanding periode yang sama sebelumnya '
                    .'('.($comparison['periode_lalu'] ?? 'bulan lalu').').';

                if ($change <= -10) {
                    $topProduct = collect($context['produk_terlaris'] ?? [])
                        ->first(fn ($product) => (int) ($product['laba'] ?? 0) > 0);
                    $productSuggestion = $topProduct
                        ? ' Fokuskan promosi pada produk "'.$topProduct['nama'].'" yang omzetnya '.$this->rp((int) $topProduct['omzet']).'.'
                        : '';
                    $recommendations[] = 'Telusuri produk dan kanal penjualan yang turun, lalu uji bundling tanpa diskon besar.'
                        .$productSuggestion;
                }
            } else {
                $trend = $context['trend'] ?? [];
                if (count($trend) >= 2) {
                    $last = (int) ($trend[count($trend) - 1]['income'] ?? 0);
                    $before = (int) ($trend[count($trend) - 2]['income'] ?? 0);
                    if ($before > 0) {
                        $delta = round((($last - $before) / $before) * 100);
                        $findings[] = 'Pendapatan '.($delta >= 0 ? 'naik ' : 'turun ').abs($delta).'% dibanding bulan sebelumnya.';
                    }
                }
            }

            if ($top && $expense > 0 && ((int) $top['total'] / $expense) > 0.5) {
                $findings[] = '"'.$top['name'].'" menyerap lebih dari 50% total pengeluaran.';
                $recommendations[] = 'Negosiasi ulang atau cari alternatif untuk pos "'.$top['name'].'".';
            }

            $target = (int) ($context['target'] ?? 0);
            if ($target > 0) {
                $pct = min(100, round($profit / $target * 100));
                $findings[] = 'Target laba tercapai '.$pct.'% dari '.$this->rp($target).'.';
                if ($pct < 70) {
                    $recommendations[] = 'Selisih target masih '.$this->rp(max(0, $target - $profit)).', perlu tambahan penjualan atau penghematan.';
                }
            }

            if ($profit < 0) {
                $h = $brief['hitung_rugi'];
                $topInfo = $brief['biaya_terbesar'];

                if (! $h['bisa_dikejar_dari_penjualan']) {
                    $strategies[] = 'Margin kontribusi belum positif; perbaiki harga jual atau HPP produk sebelum mengejar volume. '
                        .'Kurangi rugi '.$h['selisih_rugi_label'].' terlebih dahulu melalui pengendalian biaya.';
                } elseif ($h['perlu_kombinasi']) {
                    $combo = $h['kombinasi_50_50'];
                    $strategies[] = 'Tutup selisih rugi '.$h['selisih_rugi_label'].' secara realistis: tambah penjualan '
                        .$combo['tambah_penjualan_label'].' ('.$this->pct($combo['kenaikan_penjualan_persentase']).') DAN hemat biaya '
                        .$combo['penghematan_biaya_label'].' ('.$this->pct($combo['penghematan_biaya_persentase']).').';
                } else {
                    $strategies[] = 'Tutup selisih rugi '.$h['selisih_rugi_label'].' dengan tambah penjualan '
                        .$this->pct($h['kenaikan_penjualan_persentase']).' ('.$h['tambah_penjualan_untuk_impas_label'].') atau tekan biaya '
                        .$this->pct($h['penghematan_biaya_persentase']).' ('.$h['penghematan_biaya_untuk_impas_label'].') agar laba kembali ke Rp 0.';
                }

                if ($topInfo['total'] > 0) {
                    $strategies[] = 'Hemat 10% dari "'.$topInfo['nama'].'" ('.$topInfo['total_label'].') untuk mengurangi biaya '
                        .$this->rp($topInfo['penghematan_10_persen']).' bulan depan.';
                }

                if ($h['bisa_dikejar_dari_penjualan']) {
                    $strategies[] = 'Target bulan depan laba '.$h['target_laba_bulan_depan_label'].': tambah omzet '
                        .$h['tambah_penjualan_ke_target_label'].' dari '.$brief['pendapatan_label'].', lalu evaluasi tiap minggu.';
                } else {
                    $strategies[] = 'Targetkan laba '.$h['target_laba_bulan_depan_label'].' setelah margin produk kembali positif; '
                        .'pantau harga jual dan HPP setiap minggu.';
                }
            } else {
                $h = $brief['hitung_untung'];
                $price = $h['kenaikan_harga_5_persen'];
                $cost = $h['penghematan_biaya_5_persen'];
                $sales = $h['tambah_penjualan_10_persen'];

                $strategies[] = 'Naikkan harga rata-rata 5%: tambahan laba '.$price['tambah_laba_label']
                    .', laba jadi '.$price['laba_baru_label'].'.';

                $strategies[] = 'Hemat biaya 5%: tambahan laba '.$cost['tambah_laba_label']
                    .', laba jadi '.$cost['laba_baru_label'].'.';

                if ($sales['tambah_laba'] > 0) {
                    $strategies[] = 'Kejar target '.$h['target_berikutnya_label'].' (naik '.$h['selisih_target_label']
                        .' dari '.$h['laba_saat_ini_label'].') lewat tambah penjualan 10% yang diproyeksikan +'.$sales['tambah_laba_label'].'.';
                } else {
                    $strategies[] = 'Kejar target '.$h['target_berikutnya_label'].' dengan fokus pada produk bermargin positif dan pengendalian biaya.';
                }
            }
        }

        return [
            'source' => 'local',
            'model' => null,
            'notice' => $notice,
            'ringkasan' => 'Ringkasan otomatis: '.($findings[0] ?? 'Belum ada data yang bisa dianalisis.'),
            'temuan' => array_slice($findings, 0, 3),
            'rekomendasi' => array_slice($recommendations, 0, 3),
            'peringatan' => array_slice($warnings, 0, 2),
            'strategi_bulan_depan' => array_slice($strategies, 0, 3),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function rp(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function pct(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',').'%';
    }
}
