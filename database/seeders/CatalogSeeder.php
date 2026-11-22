<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Service;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    /**
     * Services, packages and add-ons. Package slugs are the labels the
     * recommender model predicts (ml/models/package_recommender.json).
     */
    public function run(): void
    {
        $catalog = [
            [
                'service' => ['name' => 'Pre-Sweet Seventeen', 'slug' => 'pre-sweet-seventeen', 'is_featured' => true, 'image_path' => '/images/gallery/personal-tulle.webp', 'description' => 'Rayakan usia 17 dengan potret yang anggun, lengkap dengan MUA dan hairdo.'],
                'packages' => [
                    ['slug' => 'sweet17-a', 'name' => 'Paket A', 'price' => 450000, 'slot_count' => 1, 'included_people' => 1, 'included_prints' => 1, 'included_mua' => 1, 'facilities' => ['MUA & hairdo', '10 foto edit', '1 cetak 8R']],
                    ['slug' => 'sweet17-b', 'name' => 'Paket B', 'price' => 650000, 'slot_count' => 2, 'included_people' => 2, 'included_prints' => 2, 'included_mua' => 1, 'facilities' => ['MUA & hairdo', '20 foto edit', '2 cetak 8R']],
                    ['slug' => 'sweet17-c', 'name' => 'Paket C', 'price' => 900000, 'slot_count' => 3, 'included_people' => 3, 'included_prints' => 3, 'included_mua' => 1, 'facilities' => ['MUA & hairdo', '30 foto edit', '3 cetak 8R', '1 kostum']],
                ],
            ],
            [
                'service' => ['name' => 'Family', 'slug' => 'family', 'is_featured' => true, 'image_path' => '/images/gallery/family-white.webp', 'description' => 'Foto keluarga di studio dengan berbagai pilihan latar dan konsep.'],
                'packages' => [
                    ['slug' => 'family-a', 'name' => 'Paket A', 'price' => 300000, 'slot_count' => 1, 'included_people' => 5, 'included_prints' => 1, 'facilities' => ['Maks. 5 orang', '10 foto edit', '1 cetak 8R']],
                    ['slug' => 'family-b', 'name' => 'Paket B', 'price' => 500000, 'slot_count' => 2, 'included_people' => 8, 'included_prints' => 2, 'facilities' => ['Maks. 8 orang', '20 foto edit', '2 cetak 8R']],
                    ['slug' => 'family-c', 'name' => 'Paket C', 'price' => 750000, 'slot_count' => 3, 'included_people' => 12, 'included_prints' => 3, 'facilities' => ['Maks. 12 orang', 'Semua file', '3 cetak 8R']],
                ],
            ],
            [
                'service' => ['name' => 'Wedding', 'slug' => 'wedding', 'is_featured' => true, 'location_type' => 'both', 'outdoor_fee' => 200000, 'image_path' => '/images/gallery/maternity-couple.webp', 'description' => 'Prewedding di studio atau di lokasi favorit Anda, lengkap dengan MUA.'],
                'packages' => [
                    ['slug' => 'prewed-basic', 'name' => 'Paket A', 'price' => 900000, 'slot_count' => 2, 'included_people' => 2, 'included_prints' => 2, 'included_mua' => 1, 'facilities' => ['2 konsep', 'MUA pengantin', '25 foto edit']],
                    ['slug' => 'prewed-premium', 'name' => 'Paket B', 'price' => 1500000, 'slot_count' => 4, 'included_people' => 2, 'included_prints' => 4, 'included_mua' => 2, 'facilities' => ['4 konsep', 'MUA berdua', '50 foto edit', '2 kostum']],
                ],
            ],
            [
                'service' => ['name' => 'Personal & Maternity', 'slug' => 'personal', 'is_featured' => true, 'image_path' => '/images/gallery/maternity-classic.webp', 'description' => 'Potret diri, pas foto, wisuda, hingga maternity yang hangat.'],
                'packages' => [
                    ['slug' => 'personal-basic', 'name' => 'Paket A', 'price' => 200000, 'slot_count' => 1, 'included_people' => 1, 'included_prints' => 0, 'facilities' => ['Personal / pas foto', '5 foto edit', 'Semua file mentah']],
                    ['slug' => 'maternity', 'name' => 'Paket B', 'price' => 550000, 'slot_count' => 2, 'included_people' => 3, 'included_prints' => 2, 'included_mua' => 1, 'facilities' => ['Maternity', 'MUA ibu', '20 foto edit', '2 cetak 8R']],
                ],
            ],
            [
                'service' => ['name' => 'Grup & Corporate', 'slug' => 'group', 'image_path' => '/images/gallery/group-office.webp', 'description' => 'Foto kantor, komunitas, atau angkatan dalam studio yang lapang.'],
                'packages' => [
                    ['slug' => 'group-basic', 'name' => 'Paket A', 'price' => 600000, 'slot_count' => 2, 'included_people' => 15, 'included_prints' => 1, 'facilities' => ['Maks. 15 orang', '15 foto edit', '1 cetak 10R']],
                    ['slug' => 'group-large', 'name' => 'Paket B', 'price' => 1100000, 'slot_count' => 3, 'included_people' => 30, 'included_prints' => 2, 'facilities' => ['Maks. 30 orang', '30 foto edit', '2 cetak 10R']],
                ],
            ],
            [
                'service' => ['name' => 'Lamaran', 'slug' => 'lamaran', 'is_featured' => true, 'location_type' => 'outdoor', 'outdoor_fee' => 150000, 'image_path' => '/images/gallery/family-classic.webp', 'description' => 'Dokumentasi acara lamaran di rumah atau gedung pilihan Anda.'],
                'packages' => [
                    ['slug' => 'lamaran-basic', 'name' => 'Paket A', 'price' => 1200000, 'slot_count' => 6, 'included_people' => 30, 'included_prints' => 2, 'facilities' => ['1 fotografer, 2 jam', '50 foto edit', 'Semua file', '2 cetak 10R']],
                    ['slug' => 'lamaran-premium', 'name' => 'Paket B', 'price' => 2200000, 'slot_count' => 12, 'included_people' => 50, 'included_prints' => 4, 'facilities' => ['1 fotografer, 4 jam', '100 foto edit', 'Album 20 halaman', 'Video highlight 1 menit']],
                ],
            ],
            [
                'service' => ['name' => 'Event', 'slug' => 'event', 'is_featured' => true, 'location_type' => 'outdoor', 'outdoor_fee' => 150000, 'image_path' => '/images/gallery/group-office.webp', 'description' => 'Ulang tahun, seminar, gathering, atau acara kantor di lokasi Anda.'],
                'packages' => [
                    ['slug' => 'event-half', 'name' => 'Paket A', 'price' => 1500000, 'slot_count' => 9, 'included_people' => 100, 'included_prints' => 0, 'facilities' => ['1 fotografer, 3 jam', 'Semua file', '75 foto edit']],
                    ['slug' => 'event-full', 'name' => 'Paket B', 'price' => 2700000, 'slot_count' => 18, 'included_people' => 200, 'included_prints' => 0, 'facilities' => ['1 fotografer, 6 jam', 'Semua file', '150 foto edit']],
                ],
            ],
            [
                'service' => ['name' => 'Documentary', 'slug' => 'documentary', 'location_type' => 'outdoor', 'outdoor_fee' => 150000, 'image_path' => '/images/gallery/family-vintage.webp', 'description' => 'Foto dokumenter bercerita: keseharian keluarga, usaha, atau proyek Anda.'],
                'packages' => [
                    ['slug' => 'documentary-story', 'name' => 'Paket A', 'price' => 1800000, 'slot_count' => 9, 'included_people' => 20, 'included_prints' => 3, 'facilities' => ['Story session 3 jam', '60 foto edit bercerita', '3 cetak 10R']],
                ],
            ],
        ];

        foreach ($catalog as $order => $entry) {
            $service = Service::updateOrCreate(['slug' => $entry['service']['slug']], $entry['service'] + ['sort_order' => $order]);

            foreach ($entry['packages'] as $package) {
                $service->packages()->updateOrCreate(['slug' => $package['slug']], $package + [
                    'extra_slot_price' => 100000,
                    'max_extra_slots' => 3,
                ]);
            }
        }

        $addons = [
            ['code' => Addon::EXTRA_PERSON, 'name' => 'Tambahan orang', 'unit_label' => 'orang', 'price' => 25000, 'max_quantity' => 30, 'description' => 'Untuk orang di luar kuota paket.'],
            ['code' => Addon::PRINT, 'name' => 'Cetak foto 8R', 'unit_label' => 'lembar', 'price' => 35000, 'max_quantity' => 30, 'description' => 'Cetak premium dengan laminasi doff.'],
            ['code' => Addon::MUA, 'name' => 'Makeup artist (MUA)', 'unit_label' => 'orang', 'price' => 250000, 'minutes_per_unit' => 45, 'max_quantity' => 6, 'description' => 'Rias & hairdo di ruang makeup sebelum sesi foto.'],
            ['code' => Addon::COSTUME, 'name' => 'Kostum tambahan', 'unit_label' => 'set', 'price' => 75000, 'minutes_per_unit' => 10, 'blocks_studio' => true, 'max_quantity' => 5, 'description' => 'Ganti kostum dari koleksi studio, menambah 10 menit sesi.'],
        ];

        foreach ($addons as $addon) {
            Addon::updateOrCreate(['code' => $addon['code']], $addon);
        }
    }
}
