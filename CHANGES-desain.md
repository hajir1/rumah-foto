# Perubahan: desain halaman publik (dari Figma)

## Yang dikerjakan
- Beranda (`resources/js/pages/public/home.tsx`) mengikuti frame Figma "Desktop - 1": navbar, hero, Our Variation Studios, Gallery (grid bento), Our Services, footer. Responsif: mobile pakai header logo di tengah + menu hamburger, kartu studio/layanan jadi carousel geser.
- Halaman lain memakai key visual yang sama (warna cokelat #764b28, Montserrat, kartu bergradasi, tombol outline): Galeri (filter kategori + lightbox), Layanan & Harga, Booking (tampilan awal, lanjut via WhatsApp), Tentang Kami, Kontak & Lokasi (peta), FAQ, Testimoni.
- Tema di `resources/css/app.css` (`brand`, `brand-light`, `brand-muted`, `placeholder`, `cream`).
- Aset Figma: ikon di `resources/js/assets/icons/`, gambar di `public/images/` (sudah WebP).
- Route publik di `routes/web.php`, controller di `app/Http/Controllers/Public/`.
- Konten sementara di `app/Support/SiteContent.php` (bentuk datanya sama dengan yang nanti datang dari database).
- Timezone `Asia/Jakarta`, locale `id`.
- Test: `tests/Feature/PublicPagesTest.php` (8 halaman + isi beranda).

## Catatan
- Font Montserrat di-self-host lewat paket `@fontsource/montserrat` (CDN font bunny.net tidak terjangkau saat build; self-host juga lebih cepat dan tidak bergantung pihak ketiga). Direktif `@fonts` di `app.blade.php` dan opsi `fonts` di `vite.config.ts` dihapus.
- Zip awal tidak berisi `composer.json`, `package.json`, `vite.config.ts`, `public/`, dan `database/`. File tersebut di zip ini disusun ulang dari Laravel React starter kit terbaru. Jika versi Anda berbeda, cukup ambil folder `app/`, `resources/`, `routes/`, `config/app.php`, `tests/`, `public/images/`, lalu tambahkan `@fontsource/montserrat` ke package.json.
- Nomor WhatsApp, email, dan link sosmed di `SiteContent::site()` masih contoh, ganti dengan data asli.
- Foto galeri/studio diambil dari frame mobile di file Figma sebagai contoh data.

## Cara menjalankan
```
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate
npm run build   # atau npm run dev
php artisan serve
php artisan test
```
