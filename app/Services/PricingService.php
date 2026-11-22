<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Package;
use App\Models\Photographer;
use App\Models\Studio;
use Illuminate\Support\Collection;

/**
 * Server-side price and duration calculation. The booking page shows the
 * same numbers live (resources/js/lib/pricing.ts), but the total stored on a
 * booking always comes from here.
 */
class PricingService
{
    /** @var Collection<string, Addon>|null */
    private ?Collection $addons = null;

    private ?int $slotMinutes = null;

    /**
     * @param  array{location?: string, extra_slots?: int, people_count?: int, print_count?: int, mua_count?: int, costume_count?: int}  $options
     * @return array{
     *     lines: list<array{key: string, label: string, quantity: int, unit_price: int, amount: int}>,
     *     total: int,
     *     dp: int,
     *     balance: int,
     *     dp_percent: int,
     *     location: string,
     *     session_minutes: int,
     *     studio_minutes: int,
     *     slots_needed: int,
     *     prep_minutes: int,
     *     total_minutes: int,
     *     addons: array<string, int>
     * }
     */
    public function quote(Package $package, ?Photographer $photographer, array $options): array
    {
        $addons = $this->addons();
        $slotMinutes = $this->slotMinutes();
        $service = $package->service;
        $location = in_array($options['location'] ?? null, $service->locations(), true) ? $options['location'] : $service->locations()[0];

        $extraSlots = min(max(0, (int) ($options['extra_slots'] ?? 0)), $package->max_extra_slots);
        $people = max(1, (int) ($options['people_count'] ?? $package->included_people));
        $prints = max(0, (int) ($options['print_count'] ?? $package->included_prints));
        $mua = min(max(0, (int) ($options['mua_count'] ?? $package->included_mua)), $people);
        // Costume changes need the studio wardrobe, so they are indoor only.
        $costumes = $location === 'indoor' ? max(0, (int) ($options['costume_count'] ?? 0)) : 0;

        $lines = [$this->line('package', "{$service->name} – {$package->name}", 1, $package->price)];

        if ($photographer && $photographer->session_fee > 0) {
            $lines[] = $this->line('photographer', "Fotografer: {$photographer->name}", 1, $photographer->session_fee);
        }

        if ($location === 'outdoor' && $service->outdoor_fee > 0) {
            $lines[] = $this->line('outdoor', 'Transport outdoor (dalam kota)', 1, $service->outdoor_fee);
        }

        if ($extraSlots > 0) {
            $lines[] = $this->line('extra_slots', "Tambahan durasi {$slotMinutes} menit", $extraSlots, $package->extra_slot_price);
        }

        $addonQuantities = [
            Addon::EXTRA_PERSON => max(0, $people - $package->included_people),
            Addon::PRINT => max(0, $prints - $package->included_prints),
            Addon::MUA => max(0, $mua - $package->included_mua),
            Addon::COSTUME => $costumes,
        ];

        foreach ($addonQuantities as $code => $quantity) {
            if ($quantity > 0 && $addon = $addons->get($code)) {
                $lines[] = $this->line($code, $addon->name, $quantity, $addon->price);
            }
        }

        $sessionMinutes = ($package->slot_count + $extraSlots) * $slotMinutes;
        $costumeMinutes = $costumes * ($addons->get(Addon::COSTUME)?->minutes_per_unit ?? 0);
        $slotsNeeded = (int) ceil(($sessionMinutes + $costumeMinutes) / $slotMinutes);
        $studioMinutes = $slotsNeeded * $slotMinutes;
        $prepMinutes = $mua * ($addons->get(Addon::MUA)?->minutes_per_unit ?? 0);
        $total = array_sum(array_column($lines, 'amount'));
        $dp = $this->downPayment($total);

        return [
            'lines' => $lines,
            'total' => $total,
            'dp' => $dp,
            'balance' => $total - $dp,
            'dp_percent' => (int) config('booking.dp_percent'),
            'location' => $location,
            'session_minutes' => $sessionMinutes,
            'studio_minutes' => $studioMinutes,
            'slots_needed' => $slotsNeeded,
            'prep_minutes' => $prepMinutes,
            'total_minutes' => $prepMinutes + $studioMinutes,
            'addons' => $addonQuantities,
        ];
    }

    /** DP share of a total, rounded up to the configured rupiah step and never above the total. */
    public function downPayment(int $total): int
    {
        $step = max(1, (int) config('booking.dp_rounding'));
        $dp = (int) (ceil($total * config('booking.dp_percent') / 100 / $step) * $step);

        return min($dp, $total);
    }

    /**
     * @return Collection<string, Addon>
     */
    public function addons(): Collection
    {
        return $this->addons ??= Addon::query()->active()->get()->keyBy('code');
    }

    public function slotMinutes(): int
    {
        return $this->slotMinutes ??= Studio::main()->slot_minutes;
    }

    /**
     * @return array{key: string, label: string, quantity: int, unit_price: int, amount: int}
     */
    private function line(string $key, string $label, int $quantity, int $unitPrice): array
    {
        return ['key' => $key, 'label' => $label, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'amount' => $quantity * $unitPrice];
    }
}
