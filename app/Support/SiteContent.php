<?php

namespace App\Support;

/**
 * Contact details shared with every page. Gallery, FAQ, testimonials and the
 * catalogs live in the database (see App\Support\Catalog).
 */
class SiteContent
{
    /**
     * @return array<string, mixed>
     */
    public static function site(): array
    {
        return [
            'name' => 'Rumah Foto',
            'tagline' => 'Studio & Outdoor Photography',
            'address' => 'Jl. Sihabu Habu No.36, Pisang Candi, Kec. Sukun, Kota Malang, Jawa Timur 65146',
            'whatsapp' => '6281234567890',
            'email' => 'halo@rumahfoto.id',
            'instagram' => 'https://www.instagram.com/rumahfoto',
            'tiktok' => 'https://www.tiktok.com/@rumahfoto',
            'linkedin' => 'https://www.linkedin.com/company/rumahfoto',
            'mapsUrl' => 'https://maps.google.com/?q=Rumah+Foto+by+Jay+Tan+Photography+Malang',
            'openingHours' => [
                ['day' => 'Senin – Sabtu', 'time' => '09.00 – 21.00'],
                ['day' => 'Minggu', 'time' => 'Tutup'],
            ],
        ];
    }
}
