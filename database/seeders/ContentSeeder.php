<?php

namespace Database\Seeders;

use App\Models\CafePhoto;
use App\Models\Faq;
use App\Models\Frame;
use App\Models\GalleryItem;
use App\Models\MakeupArtist;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    /**
     * Starter content for the public pages. Everything here is edited later from the admin panel.
     */
    public function run(): void
    {
        $gallery = [
            ['Maternity Klasik', 'maternity', 'maternity-classic'],
            ['Bersama Si Corgi', 'personal', 'personal-corgi'],
            ['Menanti Buah Hati', 'maternity', 'maternity-couple'],
            ['Keluarga Hangat', 'keluarga', 'family-white'],
            ['Gaun Tulle', 'personal', 'personal-tulle'],
            ['Foto Kantor', 'grup', 'group-office'],
            ['Ruang Hijau', 'personal', 'personal-green-room'],
            ['Keluarga Klasik', 'keluarga', 'family-classic'],
            ['Vintage Family', 'keluarga', 'family-vintage'],
            ['Negeri Ajaib', 'personal', 'personal-wonderland'],
        ];

        foreach ($gallery as $order => [$title, $category, $file]) {
            GalleryItem::updateOrCreate(['title' => $title], ['category' => $category, 'image_path' => "/images/gallery/{$file}.webp", 'sort_order' => $order]);
        }

        $frames = [
            ['Minimalis Hitam', 'minimalis', '10R (25 x 30 cm)', 'MDF finishing doff, kaca akrilik', 175000, 'minimalis-hitam', 'Bingkai tipis hitam dengan passe-partout putih. Cocok untuk dinding rumah modern.', true],
            ['Minimalis Putih', 'minimalis', '12R (30 x 40 cm)', 'MDF finishing doff, kaca akrilik', 225000, 'minimalis-putih', 'Putih bersih yang membuat foto terlihat lapang dan terang.', false],
            ['Kayu Jati', 'kayu', '12R (30 x 40 cm)', 'Kayu jati solid, kaca bening', 395000, 'kayu-jati', 'Serat kayu jati asli dengan profil timbul. Awet dan hangat.', true],
            ['Kayu Natural', 'kayu', '16R (40 x 50 cm)', 'Kayu pinus, kaca bening', 345000, 'kayu-natural', 'Warna kayu muda yang serasi dengan foto bernuansa natural.', false],
            ['Klasik Emas', 'klasik', '16R (40 x 50 cm)', 'Profil ukir finishing emas', 525000, 'klasik-emas', 'Bingkai berprofil dengan sentuhan emas untuk foto keluarga besar.', true],
            ['Klasik Gading', 'klasik', '10R (25 x 30 cm)', 'Profil ukir finishing gading', 285000, 'klasik-gading', 'Elegan dan lembut, pas untuk foto maternity dan wedding.', false],
            ['Kanvas Galeri', 'kanvas', '40 x 60 cm', 'Kanvas katun, spanram kayu 3 cm', 450000, 'kanvas-galeri', 'Dicetak langsung di kanvas tanpa kaca, tampil seperti lukisan.', true],
            ['Kanvas Dramatis', 'kanvas', '50 x 75 cm', 'Kanvas katun, spanram kayu 3 cm', 595000, 'kanvas-tulle', 'Ukuran besar untuk foto konsep yang ingin jadi pusat perhatian ruangan.', false],
        ];

        foreach ($frames as $order => [$name, $category, $size, $material, $price, $file, $description, $featured]) {
            Frame::updateOrCreate(['slug' => $file], [
                'name' => $name, 'category' => $category, 'size' => $size, 'material' => $material, 'price' => $price,
                'image_path' => "/images/frames/{$file}.webp", 'description' => $description, 'is_featured' => $featured, 'sort_order' => $order,
            ]);
        }

        // Piyee is shown with photos only. These are illustrations; replace them with real photos in Admin > Foto cafe.
        $cafePhotos = [
            ['Tampak depan Piyee', 'cafe', 'piyee-depan', true],
            ['Ruang duduk', 'cafe', 'piyee-ruang-duduk', false],
            ['Bar kopi', 'cafe', 'piyee-bar-kopi', false],
            ['Sore di dekat jendela', 'suasana', 'suasana-sore', true],
            ['Sudut baca', 'suasana', 'suasana-sudut-baca', false],
            ['Ngopi bareng sebelum sesi foto', 'suasana', 'suasana-ngopi-bareng', false],
            ['Kopi susu Piyee', 'menu', 'menu-kopi-susu', true],
            ['Es kopi susu', 'menu', 'menu-es-kopi-susu', false],
            ['Matcha latte', 'menu', 'menu-matcha-latte', false],
            ['Croissant butter', 'menu', 'menu-croissant', false],
            ['Red velvet', 'menu', 'menu-red-velvet', true],
        ];

        foreach ($cafePhotos as $order => [$title, $category, $file, $featured]) {
            CafePhoto::updateOrCreate(['image_path' => "/images/cafe/{$file}.webp"], [
                'title' => $title, 'category' => $category, 'is_featured' => $featured, 'sort_order' => $order,
            ]);
        }

        // Example partners: replace with the real MUA accounts in Admin > MUA.
        $artists = [
            ['Lisa MUA', 'lisamua', 'Wedding, lamaran & sweet seventeen'],
            ['Rani Makeup', 'ranimakeup.mlg', 'Makeup natural & hijab'],
            ['Dewi Beauty', 'dewibeauty.mua', 'Maternity & foto keluarga'],
        ];

        foreach ($artists as $order => [$name, $instagram, $specialty]) {
            MakeupArtist::updateOrCreate(['instagram' => $instagram], ['name' => $name, 'specialty' => $specialty, 'sort_order' => $order]);
        }

        $faqs = [
            ['Bagaimana cara memesan sesi foto?', 'Pilih layanan, paket, fotografer, tanggal, dan jam di halaman Booking, lalu bayar DP 30% secara online lewat Midtrans. Kode booking muncul setelah DP berhasil.'],
            ['Berapa yang harus dibayar di awal?', 'Cukup DP 30% dari total. Sisa 70% dibayar langsung di Rumah Foto saat Anda datang (tunai, transfer, QRIS, atau kartu) dengan menunjukkan kode booking.'],
            ['Apakah bisa memilih fotografer?', 'Bisa. Pilih Owner atau salah satu tim fotografer kami (Tim 1, Tim 2, dst.). Masing-masing punya contoh hasil foto dan biaya sendiri, dan jadwal yang tampil menyesuaikan pilihan Anda.'],
            ['Apakah bisa reschedule?', 'Bisa, hubungi admin melalui WhatsApp paling lambat 1 hari sebelum jadwal dengan menyertakan kode booking.'],
            ['Kapan file foto bisa diambil?', 'File foto edit dikirim dalam 3–5 hari kerja melalui tautan unduhan.'],
            ['Apakah menerima foto di luar studio?', 'Ya. Layanan Lamaran, Event, dan Documentary dilakukan di lokasi Anda, dan Wedding bisa indoor atau outdoor. Biaya transport dalam kota sudah tertera saat booking.'],
        ];

        foreach ($faqs as $order => [$question, $answer]) {
            Faq::updateOrCreate(['question' => $question], ['answer' => $answer, 'sort_order' => $order]);
        }

        $testimonials = [
            ['Dinda P.', 'Pre-sweet seventeen', 'Fotografernya sabar mengarahkan gaya, hasilnya cantik dan cepat jadi.', 5],
            ['Keluarga Santoso', 'Foto keluarga', 'Studio nyaman untuk anak-anak, latar fotonya banyak pilihan.', 5],
            ['Rizky & Ayu', 'Prewedding', 'Prewedding di studio terasa santai, tim MUA-nya juga ramah.', 4],
        ];

        foreach ($testimonials as $order => [$name, $context, $quote, $rating]) {
            Testimonial::updateOrCreate(['name' => $name], ['context' => $context, 'quote' => $quote, 'rating' => $rating, 'sort_order' => $order]);
        }
    }
}
