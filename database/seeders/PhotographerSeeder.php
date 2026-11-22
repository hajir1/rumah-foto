<?php

namespace Database\Seeders;

use App\Models\Photographer;
use Illuminate\Database\Seeder;

class PhotographerSeeder extends Seeder
{
    public function run(): void
    {
        // Customers choose the owner or a team; the team members are not named.
        $photographers = [
            ['slug' => 'owner', 'name' => 'Owner', 'title' => 'Pendiri & fotografer utama', 'experience_years' => 26, 'session_fee' => 250000, 'bio' => 'Difoto langsung oleh pendiri Rumah Foto. Spesialis potret keluarga klasik dan prewedding dengan pencahayaan dramatis.', 'portfolio' => ['/images/gallery/family-classic.webp', '/images/gallery/maternity-couple.webp', '/images/gallery/family-vintage.webp', '/images/gallery/maternity-classic.webp'], 'service_slugs' => []],
            ['slug' => 'tim-1', 'name' => 'Tim 1', 'title' => 'Tim potret & konsep', 'experience_years' => 7, 'session_fee' => 150000, 'bio' => 'Sabar mengarahkan gaya, cocok untuk sweet seventeen, maternity, dan konsep fantasi.', 'portfolio' => ['/images/gallery/personal-wonderland.webp', '/images/gallery/personal-tulle.webp', '/images/gallery/personal-corgi.webp', '/images/gallery/maternity-classic.webp'], 'service_slugs' => ['pre-sweet-seventeen', 'personal', 'wedding', 'family', 'lamaran']],
            ['slug' => 'tim-2', 'name' => 'Tim 2', 'title' => 'Tim event & dokumenter', 'experience_years' => 6, 'session_fee' => 100000, 'bio' => 'Terbiasa bergerak cepat di acara: lamaran, seminar, hingga dokumentasi kantor.', 'portfolio' => ['/images/gallery/group-office.webp', '/images/gallery/family-white.webp', '/images/gallery/family-vintage.webp'], 'service_slugs' => ['group', 'family', 'lamaran', 'event', 'documentary', 'wedding']],
            ['slug' => 'tim-3', 'name' => 'Tim 3', 'title' => 'Tim studio', 'experience_years' => 3, 'session_fee' => 0, 'bio' => 'Ceria dan dekat dengan anak-anak. Pilihan hemat tanpa biaya tambahan.', 'portfolio' => ['/images/gallery/family-white.webp', '/images/gallery/personal-green-room.webp', '/images/gallery/personal-corgi.webp'], 'service_slugs' => []],
        ];

        foreach ($photographers as $order => $photographer) {
            Photographer::updateOrCreate(['slug' => $photographer['slug']], $photographer + ['sort_order' => $order]);
        }
    }
}
