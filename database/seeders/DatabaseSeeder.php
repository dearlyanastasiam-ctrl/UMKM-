<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@umkm.test'],
            [
                'name' => 'Admin Sistem',
                'password' => 'password',
                'role' => 'admin',
                'business_name' => 'Pusat Pengelola UMKM',
            ],
        );

        $owner = User::firstOrCreate(
            ['email' => 'owner@umkm.test'],
            [
                'name' => 'Bu Sari',
                'password' => 'password',
                'role' => 'owner',
                'business_name' => 'Warung Mie Ayam Sari',
                'profit_target' => 5000000,
            ],
        );

        $cats = [];
        foreach ([
            ['Penjualan Produk', 'income', false],
            ['Uang Muka (DP)', 'income', false],
            ['Pelunasan Pesanan', 'income', false],
            ['Pendapatan Tambahan', 'income', false],
            ['Pendapatan Lainnya', 'income', false],
            ['Bahan Baku', 'expense', true],
            ['Kemasan', 'expense', true],
            ['Gas', 'expense', false],
            ['Listrik', 'expense', false],
            ['Gaji Karyawan', 'expense', false],
            ['Sewa Tempat', 'expense', false],
            ['Biaya Lainnya', 'expense', false],
        ] as [$name, $type, $hpp]) {
            $cats[$name] = Category::firstOrCreate(
                ['name' => $name, 'type' => $type],
                ['is_hpp' => $hpp],
            );
        }

        // Contoh produk usaha Mie Ayam (bisa disesuaikan untuk berbagai jenis UMKM).
        $products = [];
        foreach ([
            ['Mie Ayam Reguler', 'MIE-01', 'Makanan', 'porsi', 15000, 8500, 'Mie ayam porsi reguler dengan topping ayam kecap dan sawi'],
            ['Mie Ayam Bakso', 'MIE-02', 'Makanan', 'porsi', 18000, 10500, 'Mie ayam lengkap dengan 3 butir bakso sapi'],
            ['Mie Ayam Special', 'MIE-03', 'Makanan', 'porsi', 22000, 12500, 'Porsi jumbo ayam ekstra, bakso sapi, dan pangsit goreng'],
            ['Es Teh Manis', 'MIN-01', 'Minuman', 'gelas', 5000, 1800, 'Teh manis dingin segar'],
            ['Es Jeruk Segar', 'MIN-02', 'Minuman', 'gelas', 7000, 2800, 'Perasan jeruk segar dengan es'],
        ] as [$name, $sku, $category, $unit, $price, $costPrice, $desc]) {
            $products[$name] = Product::firstOrCreate(
                ['user_id' => $owner->id, 'name' => $name],
                [
                    'sku' => $sku,
                    'category' => $category,
                    'unit' => $unit,
                    'price' => $price,
                    'cost_price' => $costPrice,
                    'description' => $desc,
                    'is_active' => true,
                ],
            );
        }

        if ($owner->transactions()->count() > 0 || $owner->sales()->count() > 0) {
            return;
        }

        $today = now();

        // 1. Penjualan harian minggu berjalan & hari ini (otomatis masuk transaksi pemasukan).
        $dailySales = [
            0 => [
                ['Pelanggan Dine-In Pagi-Siang', ['Mie Ayam Reguler' => 18, 'Mie Ayam Bakso' => 10, 'Mie Ayam Special' => 8, 'Es Teh Manis' => 24, 'Es Jeruk Segar' => 8]],
                ['Pelanggan Sore & Takeaway', ['Mie Ayam Reguler' => 12, 'Mie Ayam Bakso' => 7, 'Mie Ayam Special' => 5, 'Es Teh Manis' => 14, 'Es Jeruk Segar' => 6]],
            ],
            1 => [
                ['Penjualan Harian Kemarin', ['Mie Ayam Reguler' => 26, 'Mie Ayam Bakso' => 14, 'Mie Ayam Special' => 11, 'Es Teh Manis' => 30, 'Es Jeruk Segar' => 10]],
            ],
            2 => [
                ['Penjualan Harian', ['Mie Ayam Reguler' => 22, 'Mie Ayam Bakso' => 12, 'Mie Ayam Special' => 9, 'Es Teh Manis' => 25, 'Es Jeruk Segar' => 9]],
            ],
            3 => [
                ['Penjualan Harian', ['Mie Ayam Reguler' => 28, 'Mie Ayam Bakso' => 15, 'Mie Ayam Special' => 10, 'Es Teh Manis' => 32, 'Es Jeruk Segar' => 11]],
            ],
            5 => [
                ['Penjualan Akhir Pekan', ['Mie Ayam Reguler' => 34, 'Mie Ayam Bakso' => 18, 'Mie Ayam Special' => 14, 'Es Teh Manis' => 40, 'Es Jeruk Segar' => 15]],
            ],
            8 => [
                ['Penjualan Harian', ['Mie Ayam Reguler' => 24, 'Mie Ayam Bakso' => 11, 'Mie Ayam Special' => 8, 'Es Teh Manis' => 26, 'Es Jeruk Segar' => 8]],
            ],
            11 => [
                ['Penjualan Harian', ['Mie Ayam Reguler' => 25, 'Mie Ayam Bakso' => 13, 'Mie Ayam Special' => 10, 'Es Teh Manis' => 28, 'Es Jeruk Segar' => 9]],
            ],
        ];

        foreach ($dailySales as $daysAgo => $entries) {
            $date = $today->copy()->subDays($daysAgo)->toDateString();
            foreach ($entries as [$buyer, $items]) {
                $this->createSaleWithTransaction($owner, $cats['Penjualan Produk'], $products, $date, $buyer, $items);
            }
        }

        // Pendapatan minuman/tambahan agar kategori pendapatan beragam.
        $owner->transactions()->create([
            'category_id' => $cats['Pendapatan Lainnya']->id,
            'date' => $today->copy()->subDays(2)->toDateString(),
            'amount' => 150000,
            'description' => 'Pesanan katering rapat RT (tambahan)',
        ]);

        // 2. Pengeluaran rinci bulan ini & hari ini (per item & satuan jelas).
        $this->createDetailedExpense($owner, $cats['Bahan Baku'], $today->toDateString(), 'Belanja bahan baku segar hari ini', [
            ['Cabai merah', 'kg', 2, 45000],
            ['Bawang merah', 'kg', 1.5, 32000],
            ['Bawang putih', 'kg', 1, 38000],
            ['Mie basah', 'kg', 7, 12000],
            ['Ayam fillet', 'kg', 4, 42000],
            ['Sawi hijau', 'kg', 3, 10000],
            ['Minyak goreng', 'liter', 2, 18000],
        ]);

        $this->createDetailedExpense($owner, $cats['Kemasan'], $today->toDateString(), 'Pembelian kemasan takeaway', [
            ['Mangkok kertas tahan panas', 'pcs', 50, 600],
            ['Sumpit & sendok plastik', 'pack', 2, 15000],
            ['Kantong plastik kresek', 'pack', 1, 18000],
        ]);

        $this->createDetailedExpense($owner, $cats['Gas'], $today->toDateString(), 'Isi ulang gas dapur', [
            ['Gas LPG 3 kg', 'tabung', 2, 22000],
        ]);

        $this->createDetailedExpense($owner, $cats['Bahan Baku'], $today->copy()->subDays(2)->toDateString(), 'Belanja bahan baku pasar induk', [
            ['Cabai merah', 'kg', 3, 44000],
            ['Bawang merah', 'kg', 2, 30000],
            ['Bawang putih', 'kg', 1.5, 38000],
            ['Mie basah', 'kg', 12, 12000],
            ['Ayam fillet', 'kg', 7, 42000],
            ['Bakso sapi', 'pack', 4, 35000],
            ['Kecap manis & bumbu', 'paket', 2, 45000],
        ]);

        $this->createDetailedExpense($owner, $cats['Gas'], $today->copy()->subDays(3)->toDateString(), 'Pembelian gas LPG', [
            ['Gas LPG 3 kg', 'tabung', 3, 22000],
        ]);

        $this->createDetailedExpense($owner, $cats['Listrik'], $today->copy()->startOfMonth()->toDateString(), 'Token listrik & air warung bulan ini', [
            ['Token listrik warung', 'bulan', 1, 350000],
            ['Air bersih & PDAM', 'bulan', 1, 120000],
        ]);

        $this->createDetailedExpense($owner, $cats['Gaji Karyawan'], $today->copy()->startOfMonth()->toDateString(), 'Gaji karyawan dapur & kasir', [
            ['Gaji juru masak', 'orang', 1, 1500000],
            ['Gaji pelayan / kasir', 'orang', 1, 1200000],
        ]);

        $this->createDetailedExpense($owner, $cats['Sewa Tempat'], $today->copy()->startOfMonth()->toDateString(), 'Sewa kios warung bulanan', [
            ['Sewa kios warung mie ayam', 'bulan', 1, 1500000],
        ]);

        $this->createDetailedExpense($owner, $cats['Biaya Lainnya'], $today->copy()->subDays(1)->toDateString(), 'Operasional harian & kebersihan', [
            ['BBM antar belanja pasar', 'liter', 4, 10000],
            ['Sabun cuci & kebersihan', 'paket', 1, 35000],
            ['Iuran kebersihan lingkungan', 'bulan', 1, 50000],
        ]);

        // 3. Data historis 5 bulan sebelumnya untuk grafik tren 6 bulan Chart.js.
        for ($m = 5; $m >= 1; $m--) {
            $base = $today->copy()->subMonthsNoOverflow($m)->startOfMonth();
            $monthDays = [3, 8, 14, 20, 25];

            foreach ($monthDays as $idx => $day) {
                $date = $base->copy()->addDays($day - 1)->toDateString();
                $regQty = 20 + ($idx * 3) + ($m % 3) * 2;
                $baksoQty = 10 + $idx * 2;
                $specQty = 7 + $idx;
                $tehQty = 25 + $idx * 3;

                $this->createSaleWithTransaction($owner, $cats['Penjualan Produk'], $products, $date, 'Rekap Penjualan', [
                    'Mie Ayam Reguler' => $regQty,
                    'Mie Ayam Bakso' => $baksoQty,
                    'Mie Ayam Special' => $specQty,
                    'Es Teh Manis' => $tehQty,
                ]);
            }

            $owner->transactions()->create([
                'category_id' => $cats['Pendapatan Tambahan']->id,
                'date' => $base->copy()->addDays(15)->toDateString(),
                'amount' => 420000 + ($m * 35000),
                'description' => 'Rekap tambahan penjualan minuman',
            ]);

            $this->createDetailedExpense($owner, $cats['Bahan Baku'], $base->copy()->addDays(5)->toDateString(), 'Belanja bahan baku bulanan', [
                ['Cabai merah', 'kg', 12 + $m, 44000],
                ['Bawang merah', 'kg', 10, 31000],
                ['Mie basah', 'kg', 55, 12000],
                ['Ayam fillet', 'kg', 32, 41000],
                ['Minyak goreng', 'liter', 12, 18000],
            ]);

            $this->createDetailedExpense($owner, $cats['Kemasan'], $base->copy()->addDays(6)->toDateString(), 'Stok kemasan bulanan', [
                ['Mangkok kertas', 'pcs', 350, 600],
                ['Plastik & sumpit', 'pack', 10, 15000],
            ]);

            $this->createDetailedExpense($owner, $cats['Gas'], $base->copy()->addDays(9)->toDateString(), 'Gas LPG bulanan', [
                ['Gas LPG 3 kg', 'tabung', 12, 22000],
            ]);

            $this->createDetailedExpense($owner, $cats['Listrik'], $base->copy()->addDays(10)->toDateString(), 'Listrik & air', [
                ['Token listrik', 'bulan', 1, 340000],
                ['Air PDAM', 'bulan', 1, 115000],
            ]);

            $this->createDetailedExpense($owner, $cats['Gaji Karyawan'], $base->copy()->addDays(24)->toDateString(), 'Gaji karyawan', [
                ['Gaji juru masak', 'orang', 1, 1500000],
                ['Gaji pelayan / kasir', 'orang', 1, 1200000],
            ]);

            $this->createDetailedExpense($owner, $cats['Sewa Tempat'], $base->copy()->addDays(1)->toDateString(), 'Sewa kios', [
                ['Sewa kios warung', 'bulan', 1, 1500000],
            ]);

            $this->createDetailedExpense($owner, $cats['Biaya Lainnya'], $base->copy()->addDays(18)->toDateString(), 'Transportasi & kebersihan', [
                ['BBM operasional', 'liter', 15, 10000],
                ['Kebersihan & perlengkapan', 'paket', 1, 90000],
            ]);
        }
    }

    private function createSaleWithTransaction(User $owner, Category $incomeCategory, array $products, string $date, string $buyer, array $items): void
    {
        $sale = $owner->sales()->create([
            'date' => $date,
            'buyer' => $buyer,
            'total_amount' => 0,
        ]);

        $total = 0;
        $summary = [];

        foreach ($items as $name => $qty) {
            $product = $products[$name];
            $subtotal = $qty * $product->price;

            $sale->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $qty,
                'unit_price' => $product->price,
                'subtotal' => $subtotal,
            ]);

            $total += $subtotal;
            $summary[] = $qty.'× '.$product->name;
        }

        $sale->update(['total_amount' => $total]);
        $sale->transaction()->create([
            'user_id' => $owner->id,
            'category_id' => $incomeCategory->id,
            'date' => $date,
            'amount' => $total,
            'description' => 'Penjualan: '.implode(', ', $summary),
        ]);
    }

    private function createDetailedExpense(User $owner, Category $category, string $date, string $description, array $items): void
    {
        $rows = collect($items)->map(function ($row) {
            [$name, $unit, $qty, $unitPrice] = $row;

            return [
                'name' => $name,
                'unit' => $unit,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => (int) round($qty * $unitPrice),
            ];
        });

        $transaction = $owner->transactions()->create([
            'category_id' => $category->id,
            'date' => $date,
            'amount' => (int) $rows->sum('subtotal'),
            'description' => $description,
        ]);

        foreach ($rows as $row) {
            $transaction->expenseItems()->create($row);
        }
    }
}
