<?php

namespace App\Support;

use App\Models\Addon;
use App\Models\GalleryItem;
use App\Models\Package;
use App\Models\Photographer;
use App\Models\Service;
use App\Models\Theme;
use Illuminate\Support\Collection;

/**
 * Explicit arrays for Inertia props, so pages never receive raw models.
 */
class CatalogPresenter
{
    /** Gallery categories used as package preview samples per service. */
    private const SAMPLE_CATEGORIES = [
        'pre-sweet-seventeen' => ['personal'],
        'family' => ['keluarga'],
        'wedding' => ['maternity', 'personal'],
        'personal' => ['personal', 'maternity'],
        'group' => ['grup', 'keluarga'],
        'lamaran' => ['outdoor', 'maternity', 'keluarga'],
        'event' => ['outdoor', 'grup'],
        'documentary' => ['outdoor', 'keluarga', 'grup'],
    ];

    /**
     * @param  Collection<int, GalleryItem>|null  $gallery
     * @return array<string, mixed>
     */
    public static function service(Service $service, ?Collection $gallery = null, int $slotMinutes = 20): array
    {
        $categories = self::SAMPLE_CATEGORIES[$service->slug] ?? [];

        return [
            'slug' => $service->slug,
            'name' => $service->name,
            'description' => $service->description,
            'image' => Media::url($service->image_path),
            'locations' => $service->locations(),
            'outdoorFee' => $service->outdoor_fee,
            'samples' => collect($gallery ?? [])
                ->filter(fn (GalleryItem $item) => in_array($item->category, $categories, true))
                ->map(fn (GalleryItem $item) => Media::url($item->image_path))->take(4)->values()->all(),
            'packages' => $service->packages->map(fn (Package $package) => self::package($package, $slotMinutes))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function package(Package $package, int $slotMinutes = 20): array
    {
        return [
            'slug' => $package->slug,
            'name' => $package->name,
            'price' => $package->price,
            'duration' => self::duration($package->slot_count * $slotMinutes),
            'slotCount' => $package->slot_count,
            'maxExtraSlots' => $package->max_extra_slots,
            'extraSlotPrice' => $package->extra_slot_price,
            'includedPeople' => $package->included_people,
            'includedPrints' => $package->included_prints,
            'includedMua' => $package->included_mua,
            'facilities' => $package->facilities ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function photographer(Photographer $photographer): array
    {
        return [
            'slug' => $photographer->slug,
            'name' => $photographer->name,
            'title' => $photographer->title,
            'bio' => $photographer->bio,
            'photo' => Media::url($photographer->photo_path),
            'fee' => $photographer->session_fee,
            'experienceYears' => $photographer->experience_years,
            'portfolio' => Media::urls($photographer->portfolio),
            'services' => $photographer->service_slugs ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function theme(Theme $theme): array
    {
        return [
            'code' => $theme->code,
            'name' => $theme->name,
            'tagline' => $theme->tagline,
            'description' => $theme->description,
            'images' => Media::urls($theme->images),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function addon(Addon $addon): array
    {
        return [
            'code' => $addon->code,
            'name' => $addon->name,
            'description' => $addon->description,
            'unitLabel' => $addon->unit_label,
            'price' => $addon->price,
            'minutesPerUnit' => $addon->minutes_per_unit,
            'blocksStudio' => $addon->blocks_studio,
            'maxQuantity' => $addon->max_quantity,
        ];
    }

    private static function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => "{$rest} menit",
            $rest === 0 => "{$hours} jam",
            default => "{$hours} jam {$rest} menit",
        };
    }
}
