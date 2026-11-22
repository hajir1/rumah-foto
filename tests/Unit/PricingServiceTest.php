<?php

use App\Models\Package;
use App\Models\Photographer;
use App\Services\PricingService;

test('quote adds extra people, prints, make-up, costumes and duration on top of the package', function () {
    $quote = app(PricingService::class)->quote(
        Package::with('service')->where('slug', 'sweet17-a')->first(), // 450k, 1 slot, 1 person, 1 print, 1 MUA
        null,
        ['location' => 'indoor', 'extra_slots' => 1, 'people_count' => 2, 'print_count' => 3, 'mua_count' => 2, 'costume_count' => 1],
    );

    expect($quote['total'])->toBe(450000 + 100000 + 25000 + 2 * 35000 + 250000 + 75000)
        ->and($quote['session_minutes'])->toBe(40)
        ->and($quote['studio_minutes'])->toBe(60) // 40 + 10 min costume, rounded up to 20-minute slots
        ->and($quote['slots_needed'])->toBe(3)
        ->and($quote['prep_minutes'])->toBe(90) // 2 × 45 min make-up
        ->and($quote['total_minutes'])->toBe(150);
});

test('quantities included in the package are not charged', function () {
    $quote = app(PricingService::class)->quote(
        Package::with('service')->where('slug', 'family-b')->first(),
        Photographer::where('slug', 'tim-3')->first(),
        ['people_count' => 8, 'print_count' => 2],
    );

    expect($quote['total'])->toBe(500000)->and($quote['lines'])->toHaveCount(1)->and($quote['dp'])->toBe(150000);
});

test('photographer fee and outdoor transport are separate lines', function () {
    $quote = app(PricingService::class)->quote(
        Package::with('service')->where('slug', 'prewed-basic')->first(), // wedding: indoor or outdoor
        Photographer::where('slug', 'tim-1')->first(),
        ['location' => 'outdoor', 'people_count' => 2, 'print_count' => 2, 'mua_count' => 1, 'costume_count' => 3],
    );

    expect(collect($quote['lines'])->pluck('amount', 'key')->all())->toBe(['package' => 900000, 'photographer' => 150000, 'outdoor' => 200000])
        ->and($quote['location'])->toBe('outdoor')
        ->and($quote['addons']['costume'])->toBe(0)
        ->and($quote['dp'] + $quote['balance'])->toBe($quote['total']);
});

test('a location the service does not offer falls back to the one it does', function () {
    $quote = app(PricingService::class)->quote(Package::with('service')->where('slug', 'event-half')->first(), null, ['location' => 'indoor']);

    expect($quote['location'])->toBe('outdoor');
});
