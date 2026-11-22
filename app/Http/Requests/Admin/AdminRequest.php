<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

abstract class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /** Id of the record being edited (null when creating). */
    protected function recordId(): ?string
    {
        return $this->route('id');
    }

    /**
     * Rules for a single image field: jpg/png/webp up to 5 MB.
     *
     * @return array<string, list<string>>
     */
    protected function imageRules(string $name): array
    {
        return [
            $name => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            "{$name}_remove" => ['nullable', 'boolean'],
        ];
    }

    /**
     * Rules for a multi-image field (kept paths + new uploads).
     *
     * @return array<string, list<string>>
     */
    protected function imagesRules(string $name, int $max = 12): array
    {
        return [
            "{$name}_keep" => ['nullable', 'array'],
            "{$name}_keep.*" => ['string'],
            "{$name}_new" => ['nullable', 'array', "max:{$max}"],
            "{$name}_new.*" => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama', 'slug' => 'slug', 'description' => 'deskripsi', 'price' => 'harga', 'image_path' => 'gambar',
            'photo_path' => 'foto', 'category' => 'kategori', 'title' => 'judul', 'question' => 'pertanyaan', 'answer' => 'jawaban',
            'quote' => 'testimoni', 'date' => 'tanggal', 'reason' => 'alasan', 'service_id' => 'layanan', 'photographer_id' => 'fotografer',
            'email' => 'email', 'password' => 'kata sandi', 'role' => 'peran', 'phone' => 'nomor WhatsApp', 'code' => 'kode',
            'session_fee' => 'biaya fotografer', 'slot_count' => 'jumlah slot', 'outdoor_fee' => 'biaya transport',
            'image_path_new.*' => 'gambar', 'images_new.*' => 'gambar', 'portfolio_new.*' => 'foto portofolio',
        ];
    }
}
