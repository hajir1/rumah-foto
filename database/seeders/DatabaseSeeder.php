<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            StudioSeeder::class,
            CatalogSeeder::class,
            ThemeSeeder::class,
            PhotographerSeeder::class,
            ContentSeeder::class,
        ]);

        // Change this password right after the first login (Admin > Pengguna).
        User::query()->firstOrCreate(['email' => 'admin@rumahfoto.test'], [
            'name' => 'Admin Rumah Foto',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }
}
