<?php

use App\Models\CafePhoto;
use App\Models\Frame;
use App\Models\Package;
use Inertia\Testing\AssertableInertia as Assert;

dataset('public pages', [
    'home' => ['/', 'public/home', ['services', 'gallery', 'promos.frames', 'promos.cafe']],
    'gallery' => ['/galeri', 'public/gallery', ['categories', 'items']],
    'services' => ['/layanan', 'public/services', ['services', 'themes']],
    'booking' => ['/booking', 'public/booking', ['services', 'photographers', 'themes', 'addons', 'questions', 'makeupArtists']],
    'about' => ['/tentang', 'public/about', ['photographers']],
    'frames' => ['/frame', 'public/frames', ['frames', 'categories']],
    'cafe' => ['/cafe', 'public/cafe', ['photos', 'categories']],
    'contact' => ['/kontak', 'public/contact', []],
    'faq' => ['/faq', 'public/faq', ['faqs']],
    'testimonials' => ['/testimoni', 'public/testimonials', ['testimonials']],
]);

test('public page renders with its props', function (string $uri, string $component, array $props) {
    $this->get($uri)
        ->assertOk()
        ->assertInertia(function (Assert $page) use ($component, $props) {
            $page->component($component)->has('site.whatsapp');

            foreach ($props as $prop) {
                $page->has($prop);
            }
        });
})->with('public pages');

test('home page leads with services and promotes the frame catalog and cafe', function () {
    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->missing('studios')
            ->has('services', 6)
            ->where('services.0.name', 'Pre-Sweet Seventeen')
            ->has('promos.frames', 4)
            ->has('promos.cafe', 4));
});

test('the quiz shows example photos for every theme', function () {
    $this->get('/booking')
        ->assertInertia(fn (Assert $page) => $page
            ->where('questions.2.id', 'style')
            ->has('questions.2.options', 4)
            ->has('questions.2.options.0.images', 3)
            ->where('questions.2.skipFor', ['lamaran', 'event', 'documentary']));
});

test('hidden frames and cafe photos are left out; the cafe shows photos only', function () {
    Frame::query()->where('slug', 'kanvas-tulle')->update(['is_active' => false]);
    CafePhoto::query()->where('title', 'Bar kopi')->update(['is_published' => false]);

    $this->get('/frame')->assertInertia(fn (Assert $page) => $page->has('frames', 7));
    $this->get('/cafe')->assertInertia(fn (Assert $page) => $page
        ->has('photos', 10)
        ->has('photos.0', fn (Assert $photo) => $photo->hasAll(['id', 'title', 'category', 'image']))
        ->where('categories', [['slug' => 'cafe', 'name' => 'Cafe'], ['slug' => 'suasana', 'name' => 'Suasana'], ['slug' => 'menu', 'name' => 'Menu']]));
});

test('packages are named Paket A, B, C in every service', function () {
    expect(Package::query()->pluck('name')->unique()->sort()->values()->all())->toBe(['Paket A', 'Paket B', 'Paket C']);
});

test('photographers are the owner and unnamed teams', function () {
    $this->get('/booking')->assertInertia(fn (Assert $page) => $page
        ->where('photographers.0.name', 'Owner')
        ->where('photographers.1.name', 'Tim 1')
        ->where('photographers.3.name', 'Tim 3'));
});
