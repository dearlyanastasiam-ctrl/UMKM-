<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Admin', 'email' => 'admin@mekarkopi.test', 'password' => 'password']);

        $cats = [];
        foreach ([
            ['Biji & Bubuk Kopi', 'Kopi sangrai pilihan untuk diseduh di rumah.'],
            ['Minuman Siap Saji', 'Minuman kopi segar yang siap dinikmati.'],
            ['Peralatan & Merchandise', 'Perlengkapan seduh dan merchandise Mekar Kopi.'],
        ] as [$name, $desc]) {
            $cats[$name] = Category::create(['name' => $name, 'slug' => Str::slug($name), 'description' => $desc]);
        }

        $items = [
            ['Biji & Bubuk Kopi', 'Robusta Premium 250 gr', 65000, 'Biji robusta sangrai medium dengan rasa kuat, aroma cokelat, dan sedikit pahit yang seimbang. Cocok untuk kopi tubruk maupun espresso.'],
            ['Biji & Bubuk Kopi', 'Arabika Gayo 250 gr', 95000, 'Biji arabika dataran tinggi dengan keasaman lembut dan aroma buah. Disangrai medium agar karakter aslinya tetap terjaga.'],
            ['Biji & Bubuk Kopi', 'Kopi Bubuk Tubruk 200 gr', 45000, 'Kopi bubuk halus siap seduh dengan cita rasa khas warung kopi tradisional. Praktis untuk keluarga.'],
            ['Minuman Siap Saji', 'Es Kopi Susu Gula Aren', 22000, 'Perpaduan espresso, susu segar, dan gula aren asli. Manis legit dan menyegarkan.'],
            ['Minuman Siap Saji', 'Kopi Hitam Panas', 15000, 'Kopi hitam seduh manual dari biji pilihan, disajikan panas tanpa gula.'],
            ['Minuman Siap Saji', 'Cold Brew Botol 250 ml', 28000, 'Kopi diseduh dingin selama 12 jam sehingga rasanya halus dan rendah asam. Dikemas dalam botol praktis.'],
            ['Peralatan & Merchandise', 'Tumbler Mekar Kopi 500 ml', 85000, 'Tumbler stainless dengan logo Mekar Kopi. Menjaga minuman tetap dingin atau panas hingga beberapa jam.'],
            ['Peralatan & Merchandise', 'French Press 350 ml', 120000, 'Alat seduh french press berbahan kaca tahan panas, mudah dibersihkan dan cocok untuk pemula.'],
        ];

        $products = [];
        foreach ($items as $index => [$cat, $name, $price, $desc]) {
            $products[] = Product::create([
                'category_id' => $cats[$cat]->id,
                'name' => $name,
                'slug' => Product::uniqueSlug($name),
                'description' => $desc,
                'price' => $price,
                'image' => $this->seedImage($index + 1),
            ]);
        }

        foreach ([
            [0, 'Budi', 'Kopinya mantap, aromanya wangi dan pengirimannya cepat.', 5],
            [1, 'Sari', 'Arabika-nya segar, asamnya pas. Pasti beli lagi.', 5],
            [3, 'Rina', 'Es kopi susunya tidak terlalu manis, favorit saya.', 4],
            [5, 'Dimas', 'Cold brew-nya halus dan praktis dibawa ke kantor.', 5],
            [6, 'Wulan', 'Tumblernya awet dan desainnya bagus.', 4],
            [2, 'Hendra', 'Kopi tubruknya mengingatkan pada kopi kampung halaman.', 5],
        ] as [$i, $name, $msg, $rating]) {
            Testimonial::create(['product_id' => $products[$i]->id, 'name' => $name, 'message' => $msg, 'rating' => $rating]);
        }
    }

    /**
     * Mengambil foto produk dari database/seeders/images/{nomor}.jpg|jpeg|png|webp
     * lalu menyimpannya ke storage/app/public/products. Jika file tidak ada, produk tanpa foto.
     */
    private function seedImage(int $number): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = database_path("seeders/images/{$number}.{$ext}");
            if (is_file($path)) {
                return Storage::disk('public')->putFileAs('products', new File($path), "seed-{$number}.{$ext}");
            }
        }

        return null;
    }
}
