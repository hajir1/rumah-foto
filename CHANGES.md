# Ringkasan perubahan

## Tahap 4: Revisi navigasi, cafe Piyee, MUA, fotografer
1. **Kuis langsung lanjut**: klik jawaban (termasuk tombol jumlah orang) otomatis pindah ke pertanyaan berikutnya; jawaban terakhir langsung menampilkan rekomendasi. Foto tema juga bisa diklik untuk memilih.
2. **Nama paket seragam**: semua layanan memakai Paket A, B, C (slug tidak berubah, jadi model rekomendasi tetap sama). Ciri lama dipindah ke baris fasilitas, misalnya "Maternity".
3. **Navbar 2 tingkat**: menu utama Studio, Frame, Cafe; subnavbar berisi halaman Studio (Beranda, Layanan, Galeri, Booking, Testimoni, FAQ, Tentang, Kontak) atau kategori Frame/Cafe (`?kategori=`). Di HP subnavbar bisa digeser.
4. **Cafe Piyee**: halaman `/cafe` kini galeri foto saja (kategori Cafe, Suasana, Menu, dengan lightbox), tanpa daftar menu/harga. Tabel `cafe_photos` menggantikan `cafe_menu_items`; dikelola di Admin > Foto cafe Piyee. Gambar contoh masih ilustrasi, ganti dengan foto asli.
5. **MUA partner**: tabel `makeup_artists` (nama, username Instagram, keahlian, foto). Daftarnya tampil di pertanyaan makeup dan di langkah racik paket saat MUA dipilih, dengan link ke instagram.com/username. Kelola di Admin > MUA partner (bisa tempel link profil, otomatis jadi username).
6. **Owner & tim**: fotografer menjadi Owner, Tim 1, Tim 2, Tim 3 (slug `owner`, `tim-1`, ...), tanpa nama orang dan tanpa inisial. Jadwal tetap diblokir per Owner/tim.
- Tes: 118 lulus di SQLite dan MySQL 8.

### Setelah update
```
php artisan migrate:fresh --seed
npm run build
```

## Tahap 3: Revisi (layanan, fotografer, DP Midtrans, frame & cafe, admin)
1. **Beranda**: bagian "Our Variation Studios" dihapus, "Our Services" naik tepat di bawah hero (6 layanan, label Indoor/Outdoor). Fotografi kini dibedakan per layanan, bukan varian studio.
2. **Tema dengan foto**: pertanyaan tema di kuis dan pilihan tema di langkah racik paket punya slider foto contoh per tema (tabel `themes`, foto bisa diganti dari admin).
3. **Indoor/outdoor per layanan**: kolom `services.location_type` (indoor, outdoor, both) + `outdoor_fee`. Lamaran, Event, Documentary = outdoor; Wedding = indoor atau outdoor. Outdoor meminta alamat lokasi dan menambah biaya transport.
4. **Pilih fotografer**: tabel `photographers` (portofolio, biaya per sesi, layanan yang ditangani) dan `photographer_time_off`. Jadwal diblokir **per fotografer**: unique index `booking_slots (photographer_id, slot_date, start_time)`; kalender & jam menyesuaikan fotografer yang dipilih.
5–6. **DP 30%**: total dihitung server, DP = 30% dibulatkan ke atas per Rp 1.000 (`BOOKING_DP_PERCENT`). Sisa 70% dibayar di studio; staf mencari kode booking di admin lalu "Catat pelunasan" (tunai/transfer/QRIS/EDC, bisa dicicil). Status: Menunggu DP → DP diterima → Lunas → Selesai.
7. **Midtrans Snap**: `PaymentService::createSnapToken()` dipanggil dari backend saat membuka `/booking/{kode}`; popup Snap terbuka di halaman itu. Status hanya berubah lewat webhook `POST /payments/notify` (verifikasi signature SHA-512, idempoten per `gateway_ref`, payload disimpan, dikecualikan dari CSRF). Email konfirmasi DP dikirim lewat queue. Tanpa kunci Midtrans, halaman tetap jalan dan mengarahkan ke WhatsApp.
8. **Frame & Cafe**: kartu bergambar di beranda menuju katalog `/frame` dan menu `/cafe` (filter kategori, urutan harga). Gambar frame dibuat dari foto galeri; gambar menu cafe masih ilustrasi, ganti dengan foto asli dari admin.
9. **Admin `/admin`** (login `/login`, role admin): dashboard (sesi hari ini, DP & pelunasan bulan ini, sisa tagihan, cari kode booking), booking (detail, pelunasan, selesai, batal), pembayaran, pelanggan, fotografer, libur fotografer, hari libur studio, jam operasional, layanan, paket, tema, add-on, frame, cafe, galeri, FAQ, testimoni, pengguna. Semua daftar punya pencarian, filter, sorting, pagination (10/25/50/100), upload gambar jpg/png/webp maks. 5 MB.
- Model rekomendasi dilatih ulang dengan momen baru (lamaran, event, dokumenter), akurasi CV 90,8%, dan kini juga menyarankan fotografer sesuai budget.
- Galeri, FAQ, testimoni pindah ke database agar bisa dikelola dari admin.
- Tes: 114 lulus (`php artisan test`), termasuk webhook palsu ditolak, webhook ganda idempoten, akses admin tanpa login.

### Setelah update
```
php artisan migrate:fresh --seed   # skema baru (data contoh ikut dibuat)
php artisan storage:link           # untuk gambar yang diunggah dari admin
php artisan queue:work             # mengirim email konfirmasi DP
```
- **MySQL**: migration `2026_11_07_000002` sudah diperbaiki (error 1553 saat drop unique index `booking_slots`). Jika migrate sempat gagal di tengah, jalankan ulang dengan `php artisan migrate:fresh --seed`. Seluruh tes kini juga lulus di MySQL 8.
- Login admin awal: `admin@rumahfoto.test` / `password` (segera ganti di Admin > Pengguna admin).
- Isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` di `.env` (sandbox dulu), lalu set *Payment Notification URL* di dashboard Midtrans ke `https://domain-anda/payments/notify`.

## Tahap 2: Booking wizard, kalkulator, blokir slot
**Alur `/booking` (4 langkah):**
1. **Kebutuhan (quiz):** momen, jumlah orang, tema, budget, MUA, cetak. Jawaban dikirim lewat partial reload Inertia (`only: ['recommendation']`), server menjalankan model scikit-learn dan mengembalikan paket rekomendasi (+ % kecocokan, alasan, 2 alternatif), studio yang muat untuk jumlah orang, dan jawaban otomatis untuk pertanyaan yang relevan (kapasitas, durasi, biaya, makeup, cetak, reschedule).
2. **Racik paket:** layanan & paket, studio (yang kapasitasnya kurang otomatis nonaktif), durasi (kelipatan 20 menit), jumlah orang, cetak 8R, MUA, kostum tambahan. Total biaya, durasi sesi, dan total waktu (termasuk makeup) dihitung real-time, plus preview paket (foto studio, contoh hasil, alur waktu).
3. **Jadwal:** kalender bulanan (tanggal tutup/libur/penuh/lewat nonaktif) + grid slot 20 menit dari jam operasional. Jam mulai otomatis mengambil N slot berurutan sesuai durasi; rentang yang bentrok/lewat jam tutup ditolak.
4. **Data & konfirmasi:** nama, email, WhatsApp, catatan, S&K, izin sosmed → booking `pending_payment`, slot ditahan 15 menit, halaman status `/booking/{kode}` dengan hitung mundur.

**Anti double booking:** `booking_slots` punya unique index `(studio_id, slot_date, start_time)`. Pembuatan booking di dalam `DB::transaction`; request kedua untuk slot yang sama ditolak dengan pesan "Slot sudah dipesan". Booking yang lewat 15 menit di-expire oleh `php artisan bookings:expire` (dijadwalkan tiap menit) dan langsung dilepas juga saat ada booking baru.

**Harga dihitung di server** (`PricingService`); angka di browser hanya estimasi (`resources/js/lib/pricing.ts`, rumus sama).

**File utama:**
- Migration: `database/migrations/2026_11_05_*` (studios, operating_hours, blocked_dates, services, packages, addons, customers, bookings, booking_addons, booking_slots)
- Seeder: `StudioSeeder` (4 studio, Senin–Sabtu 09.00–21.00, Minggu tutup), `CatalogSeeder` (5 layanan, 12 paket, 4 add-on)
- Service: `AvailabilityService`, `PricingService`, `BookingService`, `RecommendationService`
- `app/Http/Requests/StoreBookingRequest.php`, `RecommendationRequest.php`
- `app/Console/Commands/ExpireBookings.php`, `ExportBookingsForTraining.php`
- ML: folder `ml/` (lihat `ml/README.md`)
- React: `resources/js/pages/public/booking.tsx`, `booking-status.tsx`, `resources/js/components/booking/*`
- Test: `tests/Feature/BookingTest.php`, `tests/Unit/PricingServiceTest.php`, `tests/Unit/RecommendationServiceTest.php`

**Belum dikerjakan:** pembayaran Midtrans + webhook, email invoice, login Google, voucher, pilihan background, panel admin (jam operasional & blokir tanggal sementara lewat seeder/DB).

## Tahap 1: Desain halaman publik dari Figma
- Beranda mengikuti frame Figma "Desktop - 1", responsif; halaman lain memakai key visual yang sama.
- Tema di `resources/css/app.css`, font Montserrat self-host (`@fontsource/montserrat`).
- Aset Figma di `resources/js/assets/icons/` dan `public/images/`.

## Catatan
- Zip awal tidak berisi `composer.json`, `package.json`, `vite.config.ts`, `public/`, `database/`; file tersebut disusun ulang dari Laravel React starter kit terbaru.
- Nomor WhatsApp, sosmed, harga paket, nama fotografer, frame, dan menu cafe masih contoh (`app/Support/SiteContent.php`, `database/seeders/`).

## Cara menjalankan
```
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run build            # atau npm run dev
php artisan serve
php artisan schedule:work   # menjalankan bookings:expire tiap menit (di server: cron schedule:run)
php artisan test
```
