<?php

namespace Database\Seeders;

use App\Models\Studio;
use Illuminate\Database\Seeder;

class StudioSeeder extends Seeder
{
    /**
     * The studio building, its opening hours and the slot length. Indoor
     * sessions take place here; photographers follow these hours for every
     * session. Admins change these later from the panel.
     */
    public function run(): void
    {
        $studio = Studio::updateOrCreate(['slug' => 'rumah-foto-malang'], [
            'name' => 'Rumah Foto Malang',
            'description' => 'Studio indoor dengan beberapa set tema: klasik, natural, fantasi, dan minimalis.',
            'image_path' => '/images/gallery/family-white.webp',
            'address' => 'Jl. Sihabu Habu No.36, Pisang Candi, Kec. Sukun, Kota Malang',
            'capacity_people' => 30,
            'slot_minutes' => 20,
        ]);

        foreach (range(1, 7) as $day) {
            $studio->operatingHours()->updateOrCreate(['day_of_week' => $day], [
                'open_time' => '09:00',
                'close_time' => '21:00',
                'is_closed' => $day === 7, // closed on Sunday
            ]);
        }
    }
}
