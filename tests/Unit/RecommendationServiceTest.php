<?php

use App\Services\RecommendationService;

test('the exported decision tree returns a probability per package', function () {
    $probabilities = app(RecommendationService::class)->predict([
        'occasion' => 'sweet17', 'people' => 1, 'style' => 'fantasy', 'budget' => 1000, 'mua' => true, 'prints' => 4,
    ]);

    expect(array_sum($probabilities))->toEqualWithDelta(1, 0.01)
        ->and(array_keys($probabilities, max($probabilities))[0])->toBe('sweet17-c');
});

test('recommendations follow the occasion and group size', function (array $answers, string $package) {
    expect(app(RecommendationService::class)->recommend($answers)['package'])->toBe($package);
})->with([
    'small family' => [['occasion' => 'family', 'people' => 4, 'style' => 'minimal', 'budget' => 250, 'mua' => false, 'prints' => 0], 'family-a'],
    'big family' => [['occasion' => 'family', 'people' => 11, 'style' => 'classic', 'budget' => 1000, 'mua' => false, 'prints' => 2], 'family-c'],
    'big group' => [['occasion' => 'group', 'people' => 25, 'style' => 'classic', 'budget' => 1500, 'mua' => false, 'prints' => 2], 'group-large'],
    'premium prewedding' => [['occasion' => 'prewedding', 'people' => 2, 'style' => 'fantasy', 'budget' => 1500, 'mua' => true, 'prints' => 4], 'prewed-premium'],
]);

test('the suggested photographer takes the service and fits the budget', function () {
    $recommendation = app(RecommendationService::class)->recommend([
        'occasion' => 'family', 'people' => 4, 'style' => 'minimal', 'budget' => 400, 'mua' => false, 'prints' => 1,
    ]);

    // family-a is Rp300.000: only photographers with a fee up to Rp100.000 keep it within Rp400.000.
    expect($recommendation['config']['photographer'])->toBe('tim-2')
        ->and($recommendation['total'])->toBeLessThanOrEqual(400000);
});

test('event recommendations come from the outdoor services', function () {
    $recommendation = app(RecommendationService::class)->recommend([
        'occasion' => 'event', 'people' => 150, 'style' => 'natural', 'budget' => 2500, 'mua' => false, 'prints' => 0,
    ]);

    expect($recommendation['package'])->toBe('event-full')
        ->and($recommendation['config']['location'])->toBe('outdoor');
});
