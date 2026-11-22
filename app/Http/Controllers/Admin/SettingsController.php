<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Studio details, slot length and weekly opening hours (the schedule every photographer follows). */
class SettingsController extends Controller
{
    private const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    public function edit(): Response
    {
        $studio = Studio::main();

        return Inertia::render('admin/settings', [
            'studio' => $studio->only(['name', 'address', 'description', 'capacity_people', 'slot_minutes']),
            'hours' => collect(self::DAYS)->map(function (string $label, int $day) use ($studio) {
                $hours = $studio->operatingHours->firstWhere('day_of_week', $day);

                return [
                    'day' => $day,
                    'label' => $label,
                    'open_time' => $hours?->open_time ? substr($hours->open_time, 0, 5) : '09:00',
                    'close_time' => $hours?->close_time ? substr($hours->close_time, 0, 5) : '21:00',
                    'is_closed' => (bool) ($hours?->is_closed ?? false),
                ];
            })->values(),
            'dpPercent' => (int) config('booking.dp_percent'),
            'midtransConfigured' => filled(config('services.midtrans.server_key')),
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $studio = Studio::main();
        $data = $request->validated();

        DB::transaction(function () use ($studio, $data) {
            $studio->update(collect($data)->only(['name', 'address', 'description', 'capacity_people', 'slot_minutes'])->all());

            foreach ($data['hours'] as $hours) {
                $studio->operatingHours()->updateOrCreate(['day_of_week' => $hours['day']], [
                    'open_time' => $hours['open_time'],
                    'close_time' => $hours['close_time'],
                    'is_closed' => (bool) $hours['is_closed'],
                ]);
            }
        });

        return back()->with('success', 'Pengaturan studio disimpan.');
    }
}
