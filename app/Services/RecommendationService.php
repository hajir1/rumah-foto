<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Photographer;
use App\Models\Theme;
use App\Support\Media;
use App\Support\Rupiah;
use RuntimeException;

/**
 * Recommends a package from the booking quiz.
 *
 * The prediction comes from a scikit-learn DecisionTreeClassifier trained in
 * ml/train.py and exported to ml/models/package_recommender.json; this class
 * only walks the exported tree, so production needs no Python. Theme,
 * location, photographer, add-ons and the automatic answers are derived from
 * the prediction.
 */
class RecommendationService
{
    public const OCCASIONS = [
        'sweet17' => 'Pre-Sweet Seventeen',
        'family' => 'Foto keluarga',
        'prewedding' => 'Prewedding',
        'personal' => 'Personal / pas foto',
        'maternity' => 'Maternity',
        'group' => 'Grup / kantor',
        'graduation' => 'Wisuda',
        'lamaran' => 'Lamaran',
        'event' => 'Event / acara',
        'documentary' => 'Dokumenter',
    ];

    /** Occasions shot at the customer's location: the theme question is skipped. */
    public const OUTDOOR_OCCASIONS = ['lamaran', 'event', 'documentary'];

    /** Model style features; names and photos come from the themes table. */
    public const STYLES = ['classic', 'natural', 'fantasy', 'minimal'];

    public const BUDGETS = [
        250 => 'Di bawah Rp 300 rb',
        400 => 'Rp 300 – 500 rb',
        650 => 'Rp 500 – 800 rb',
        1000 => 'Rp 800 rb – 1,2 jt',
        1500 => 'Rp 1,2 – 2 jt',
        2500 => 'Di atas Rp 2 jt',
    ];

    public const PRINTS = [0 => 'Tidak perlu', 2 => '1 – 2 lembar', 4 => '3 – 4 lembar', 6 => '5 lembar atau lebih'];

    /** @var array<string, mixed>|null */
    private ?array $model = null;

    public function __construct(private PricingService $pricing) {}

    /**
     * Quiz definition sent to the booking page.
     *
     * @return list<array<string, mixed>>
     */
    public function questions(): array
    {
        $options = fn (array $items) => collect($items)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values()->all();
        $themes = Theme::query()->active()->ordered()->get()->filter(fn (Theme $theme) => in_array($theme->code, self::STYLES, true));

        return [
            ['id' => 'occasion', 'title' => 'Untuk momen apa?', 'type' => 'choice', 'options' => $options(self::OCCASIONS)],
            ['id' => 'people', 'title' => 'Foto untuk berapa orang?', 'type' => 'number', 'min' => 1, 'max' => 200],
            [
                'id' => 'style',
                'title' => 'Tema seperti apa yang Anda suka?',
                'hint' => 'Geser foto untuk melihat contoh hasil tiap tema.',
                'type' => 'choice',
                'skipFor' => self::OUTDOOR_OCCASIONS,
                'options' => $themes->map(fn (Theme $theme) => [
                    'value' => $theme->code,
                    'label' => $theme->name,
                    'description' => $theme->tagline,
                    'images' => Media::urls($theme->images),
                ])->values()->all(),
            ],
            ['id' => 'budget', 'title' => 'Berapa kisaran budget Anda?', 'type' => 'choice', 'options' => $options(self::BUDGETS)],
            ['id' => 'mua', 'title' => 'Perlu makeup artist?', 'type' => 'choice', 'options' => [['value' => '1', 'label' => 'Ya, sekalian dirias'], ['value' => '0', 'label' => 'Tidak, saya rias sendiri']]],
            ['id' => 'prints', 'title' => 'Mau cetak berapa foto?', 'type' => 'choice', 'options' => $options(self::PRINTS)],
        ];
    }

    /**
     * @param  array{occasion: string, people: int, style: string, budget: int, mua: bool, prints: int}  $answers
     * @return array<string, mixed>|null
     */
    public function recommend(array $answers): ?array
    {
        $probabilities = $this->predict($answers);
        $packages = Package::query()->active()->with('service')->whereIn('slug', array_keys($probabilities))->get()->keyBy('slug');

        $ranked = collect($probabilities)
            ->filter(fn (float $probability, string $slug) => $packages->has($slug))
            ->sortDesc()
            ->take(3);

        if ($ranked->isEmpty()) {
            return null;
        }

        $package = $packages->get($ranked->keys()->first());
        $location = $package->service->locations()[0];
        $config = [
            'service' => $package->service->slug,
            'package' => $package->slug,
            'location' => $location,
            'theme' => $location === 'indoor' ? $answers['style'] : null,
            'photographer' => null,
            'extra_slots' => 0,
            'people_count' => $answers['people'],
            'print_count' => max($answers['prints'], $package->included_prints),
            'mua_count' => $answers['mua'] ? max($package->included_mua, 1) : $package->included_mua,
            'costume_count' => 0,
        ];
        $photographer = $this->photographerFor($package, $config, $answers['budget'] * 1000);
        $config['photographer'] = $photographer?->slug;
        $quote = $this->pricing->quote($package, $photographer, $config);

        return [
            'package' => $package->slug,
            'match' => round($ranked->first() * 100),
            'reasons' => $this->reasons($package, $photographer, $answers, $quote['total']),
            'alternatives' => $ranked->slice(1)
                ->map(fn (float $probability, string $slug) => ['package' => $slug, 'match' => round($probability * 100)])
                ->values()->all(),
            'config' => $config,
            'total' => $quote['total'],
            'dp' => $quote['dp'],
            'faqs' => $this->answers($package, $photographer, $answers, $quote),
            'model' => [
                'name' => $this->model()['model'],
                'accuracy' => round(($this->model()['metrics']['cv_accuracy'] ?? 0) * 100),
                'trained_at' => $this->model()['trained_at'],
            ],
        ];
    }

    /**
     * Class probabilities for the answers, from the exported decision tree.
     *
     * @return array<string, float>
     */
    public function predict(array $answers): array
    {
        $model = $this->model();
        $vector = $this->encode($answers, $model['features']);
        $node = $model['nodes'][0];

        while (! isset($node['leaf'])) {
            $node = $model['nodes'][$vector[$node['f']] <= $node['t'] ? $node['l'] : $node['r']];
        }

        return array_combine($model['classes'], $node['leaf']);
    }

    /**
     * Same encoding as ml/features.py.
     *
     * @param  list<string>  $features
     * @return list<float>
     */
    private function encode(array $answers, array $features): array
    {
        $values = [
            'people' => (float) $answers['people'],
            'budget_k' => (float) $answers['budget'],
            'prints' => (float) $answers['prints'],
            'wants_mua' => $answers['mua'] ? 1.0 : 0.0,
            "occasion_{$answers['occasion']}" => 1.0,
            "style_{$answers['style']}" => 1.0,
        ];

        return array_map(fn (string $feature) => $values[$feature] ?? 0.0, $features);
    }

    /**
     * The most experienced photographer for this service whose fee still keeps
     * the total within budget; the most affordable one otherwise.
     */
    private function photographerFor(Package $package, array $config, int $budget): ?Photographer
    {
        $photographers = Photographer::query()->active()->ordered()->get()
            ->filter(fn (Photographer $photographer) => $photographer->handles($package->service->slug))
            ->sortByDesc('session_fee');

        return $photographers->first(fn (Photographer $photographer) => $this->pricing->quote($package, $photographer, $config)['total'] <= $budget)
            ?? $photographers->sortBy('session_fee')->first();
    }

    /**
     * @return list<string>
     */
    private function reasons(Package $package, ?Photographer $photographer, array $answers, int $total): array
    {
        $reasons = ['Paling cocok untuk '.strtolower(self::OCCASIONS[$answers['occasion']]).'.'];

        $reasons[] = $answers['people'] <= $package->included_people
            ? "Kuota {$package->included_people} orang sudah cukup untuk {$answers['people']} orang."
            : 'Kuota paket '.$package->included_people.' orang, sisanya dihitung sebagai tambahan orang.';

        if ($answers['mua']) {
            $reasons[] = $package->included_mua > 0 ? 'Sudah termasuk makeup artist.' : 'Makeup artist ditambahkan sebagai add-on.';
        }

        if ($photographer) {
            $reasons[] = "Fotografer: {$photographer->name} ({$photographer->title}), cocok untuk layanan ini.";
        }

        $reasons[] = $total <= $answers['budget'] * 1000
            ? 'Estimasi '.Rupiah::format($total).', masih sesuai budget Anda.'
            : 'Estimasi '.Rupiah::format($total).', sedikit di atas budget. Kurangi add-on bila perlu.';

        return $reasons;
    }

    /**
     * Questions customers usually ask, answered for their own selection.
     *
     * @return list<array{question: string, answer: string}>
     */
    private function answers(Package $package, ?Photographer $photographer, array $answers, array $quote): array
    {
        $outdoor = $quote['location'] === 'outdoor';
        $locations = $package->service->locations();

        $faqs = [
            [
                'question' => 'Fotonya di studio atau di luar?',
                'answer' => match (true) {
                    count($locations) > 1 => 'Bisa keduanya. Pilih indoor (di studio) atau outdoor (lokasi Anda) di langkah berikutnya.',
                    $outdoor => 'Layanan ini dilakukan di lokasi Anda. Biaya transport dalam kota sudah termasuk dalam estimasi.',
                    default => 'Di studio Rumah Foto, dengan set sesuai tema pilihan Anda.',
                },
            ],
            [
                'question' => 'Siapa fotografernya?',
                'answer' => $photographer
                    ? "Kami sarankan {$photographer->name} ({$photographer->title}). Anda bisa melihat contoh hasil foto dan memilih fotografer lain di langkah berikutnya; jadwal yang tersedia mengikuti fotografer yang dipilih."
                    : 'Pilih fotografer di langkah berikutnya; jadwal yang tersedia mengikuti fotografer yang dipilih.',
            ],
            [
                'question' => 'Berapa lama sesi saya?',
                'answer' => "Sesi foto {$quote['studio_minutes']} menit".($outdoor ? ' di lokasi.' : ' di studio.')
                    .($quote['prep_minutes'] > 0 ? " Datang {$quote['prep_minutes']} menit lebih awal untuk makeup, jadi total sekitar {$quote['total_minutes']} menit." : ''),
            ],
            [
                'question' => 'Berapa estimasi biayanya?',
                'answer' => 'Sekitar '.Rupiah::format($quote['total']).". Saat booking cukup bayar DP {$quote['dp_percent']}% (".Rupiah::format($quote['dp']).'), sisanya dibayar di studio. Durasi, cetak foto, dan add-on masih bisa diubah di langkah berikutnya.',
            ],
            [
                'question' => 'Apakah sudah termasuk makeup?',
                'answer' => $package->included_mua > 0
                    ? "Ya, paket ini sudah termasuk makeup untuk {$package->included_mua} orang."
                    : 'Belum. Tambahkan add-on makeup artist bila diperlukan.',
            ],
            [
                'question' => 'Apakah fotonya dicetak?',
                'answer' => $package->included_prints > 0
                    ? "Paket ini sudah termasuk {$package->included_prints} cetak 8R. Cetak tambahan bisa dipilih di kalkulator."
                    : 'Paket ini berupa file digital. Cetak 8R bisa ditambahkan di kalkulator.',
            ],
            [
                'question' => 'Bagaimana jika jadwal saya berubah?',
                'answer' => 'Reschedule bisa dilakukan lewat WhatsApp admin paling lambat 1 hari sebelum jadwal dengan menyertakan kode booking.',
            ],
        ];

        return $faqs;
    }

    /**
     * @return array<string, mixed>
     */
    private function model(): array
    {
        if ($this->model !== null) {
            return $this->model;
        }

        $path = base_path('ml/models/package_recommender.json');

        if (! is_file($path)) {
            throw new RuntimeException('Recommender model not found. Run ml/train.py first.');
        }

        return $this->model = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }
}
