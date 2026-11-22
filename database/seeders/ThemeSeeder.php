<?php

namespace Database\Seeders;

use App\Models\Theme;
use Illuminate\Database\Seeder;

class ThemeSeeder extends Seeder
{
    /**
     * Photo themes shown with sample photos in the booking quiz. The codes are
     * the recommender's style features and must not be renamed.
     */
    public function run(): void
    {
        $themes = [
            ['code' => 'classic', 'name' => 'Klasik & elegan', 'tagline' => 'Latar gelap, lampu hangat, properti vintage', 'description' => 'Nuansa formal dan mewah. Cocok untuk foto keluarga besar, wisuda, dan potret resmi.', 'images' => ['/images/gallery/family-classic.webp', '/images/gallery/family-vintage.webp', '/images/gallery/maternity-classic.webp']],
            ['code' => 'natural', 'name' => 'Natural & hangat', 'tagline' => 'Bunga, tanaman, dan cahaya lembut', 'description' => 'Terasa santai dan segar, seperti foto di taman. Cocok untuk personal, sweet seventeen, dan foto bersama hewan.', 'images' => ['/images/gallery/personal-corgi.webp', '/images/gallery/group-office.webp', '/images/gallery/personal-green-room.webp']],
            ['code' => 'fantasy', 'name' => 'Fantasi & dramatis', 'tagline' => 'Set dongeng, gaun tulle, warna berani', 'description' => 'Konsep unik bercerita, seperti negeri ajaib. Cocok untuk sweet seventeen dan konsep kreatif.', 'images' => ['/images/gallery/personal-wonderland.webp', '/images/gallery/personal-tulle.webp', '/images/gallery/personal-green-room.webp']],
            ['code' => 'minimal', 'name' => 'Minimalis & bersih', 'tagline' => 'Latar putih terang, fokus ke ekspresi', 'description' => 'Rapi dan timeless. Cocok untuk keluarga, maternity, dan foto profil.', 'images' => ['/images/gallery/family-white.webp', '/images/gallery/maternity-couple.webp']],
        ];

        foreach ($themes as $order => $theme) {
            Theme::updateOrCreate(['code' => $theme['code']], $theme + ['sort_order' => $order]);
        }
    }
}
