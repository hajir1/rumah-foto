<?php

namespace App\Http\Requests;

use App\Models\Addon;
use App\Models\Package;
use App\Models\Photographer;
use App\Models\Studio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'package' => ['required', 'string', Rule::exists('packages', 'slug')->where('is_active', true)->whereNull('deleted_at')],
            'photographer' => ['required', 'string', Rule::exists('photographers', 'slug')->where('is_active', true)->whereNull('deleted_at')],
            'location' => ['required', Rule::in(['indoor', 'outdoor'])],
            'location_address' => ['nullable', 'required_if:location,outdoor', 'string', 'max:255'],
            'theme' => ['nullable', 'string', Rule::exists('themes', 'code')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'extra_slots' => ['required', 'integer', 'min:0', 'max:6'],
            'people_count' => ['required', 'integer', 'min:1', 'max:300'],
            'print_count' => ['required', 'integer', 'min:0', 'max:50'],
            'mua_count' => ['required', 'integer', 'min:0', 'lte:people_count'],
            'costume_count' => ['required', 'integer', 'min:0', 'max:10'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'terms' => ['accepted'],
            'consent_social' => ['boolean'],
            'quiz_answers' => ['nullable', 'array'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $package = Package::query()->with('service')->where('slug', $this->input('package'))->first();
                $photographer = Photographer::query()->where('slug', $this->input('photographer'))->first();
                $location = $this->input('location');

                if ($package && ! in_array($location, $package->service->locations(), true)) {
                    $validator->errors()->add('location', "Layanan {$package->service->name} tidak tersedia untuk sesi {$location}.");
                }

                if ($package && $photographer && ! $photographer->handles($package->service->slug)) {
                    $validator->errors()->add('photographer', "{$photographer->name} tidak menangani layanan {$package->service->name}.");
                }

                $studio = Studio::main();
                if ($location === 'indoor' && $this->integer('people_count') > $studio->capacity_people) {
                    $validator->errors()->add('people_count', "Studio kami menampung maksimal {$studio->capacity_people} orang.");
                }

                if ($package && $this->integer('extra_slots') > $package->max_extra_slots) {
                    $validator->errors()->add('extra_slots', 'Tambahan durasi melebihi batas paket.');
                }

                $limits = Addon::query()->pluck('max_quantity', 'code');
                if ($this->integer('costume_count') > ($limits[Addon::COSTUME] ?? 0)) {
                    $validator->errors()->add('costume_count', 'Jumlah kostum melebihi batas.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photographer.required' => 'Pilih fotografer terlebih dahulu.',
            'location.required' => 'Pilih lokasi sesi.',
            'location_address.required_if' => 'Alamat lokasi outdoor wajib diisi.',
            'package.required' => 'Pilih paket terlebih dahulu.',
            'date.required' => 'Pilih tanggal sesi.',
            'date.after_or_equal' => 'Tanggal sudah lewat.',
            'start_time.required' => 'Pilih jam mulai sesi.',
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp tidak valid, contoh: 081234567890.',
            'terms.accepted' => 'Anda harus menyetujui syarat & ketentuan.',
            'mua_count.lte' => 'Jumlah MUA tidak boleh melebihi jumlah orang.',
        ];
    }
}
