<?php

namespace App\Support;

use App\Models\CafePhoto;
use App\Models\Faq;
use App\Models\Frame;
use App\Models\GalleryItem;
use App\Models\MakeupArtist;
use App\Models\Photographer;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\Theme;

/**
 * Shared catalog queries for the public pages, returned as explicit arrays.
 */
class Catalog
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function services(bool $featuredOnly = false): array
    {
        $gallery = GalleryItem::query()->published()->get();

        return Service::query()
            ->ordered()
            ->when($featuredOnly, fn ($query) => $query->where('is_featured', true))
            ->with(['packages' => fn ($query) => $query->active()->orderBy('price')])
            ->get()
            ->map(fn (Service $service) => CatalogPresenter::service($service, $gallery))->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function photographers(): array
    {
        return Photographer::query()->active()->ordered()->get()
            ->map(fn (Photographer $photographer) => CatalogPresenter::photographer($photographer))->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function themes(): array
    {
        return Theme::query()->active()->ordered()->get()
            ->map(fn (Theme $theme) => CatalogPresenter::theme($theme))->all();
    }

    /**
     * @return list<array{id: int, title: string, category: string, image: string}>
     */
    public static function gallery(): array
    {
        return GalleryItem::query()->published()->get()
            ->map(fn (GalleryItem $item) => ['id' => $item->id, 'title' => $item->title, 'category' => $item->category, 'image' => Media::url($item->image_path)])
            ->all();
    }

    /**
     * @return list<array{slug: string, name: string}>
     */
    public static function galleryCategories(): array
    {
        $used = GalleryItem::query()->published()->reorder()->distinct()->pluck('category')->all();

        return collect(GalleryItem::CATEGORIES)
            ->filter(fn ($name, $slug) => in_array($slug, $used, true))
            ->map(fn ($name, $slug) => ['slug' => $slug, 'name' => $name])->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function frames(bool $featuredOnly = false): array
    {
        return Frame::query()->active()
            ->when($featuredOnly, fn ($query) => $query->where('is_featured', true))
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Frame $frame) => [
                'id' => $frame->id,
                'slug' => $frame->slug,
                'name' => $frame->name,
                'category' => $frame->category,
                'size' => $frame->size,
                'material' => $frame->material,
                'price' => $frame->price,
                'image' => Media::url($frame->image_path),
                'description' => $frame->description,
            ])->all();
    }

    /**
     * Frame categories that have at least one active frame.
     *
     * @return list<array{slug: string, name: string}>
     */
    public static function frameCategories(): array
    {
        $used = Frame::query()->active()->distinct()->pluck('category')->all();

        return collect(Frame::CATEGORIES)
            ->filter(fn ($name, $slug) => in_array($slug, $used, true))
            ->map(fn ($name, $slug) => ['slug' => $slug, 'name' => $name])->values()->all();
    }

    /**
     * @return list<array{id: int, title: string, category: string, image: string|null}>
     */
    public static function cafePhotos(bool $featuredOnly = false): array
    {
        return CafePhoto::query()->published()
            ->when($featuredOnly, fn ($query) => $query->where('is_featured', true))
            ->get()
            ->map(fn (CafePhoto $photo) => [
                'id' => $photo->id,
                'title' => $photo->title,
                'category' => $photo->category,
                'image' => Media::url($photo->image_path),
            ])->all();
    }

    /**
     * @return list<array{slug: string, name: string}>
     */
    public static function cafeCategories(): array
    {
        $used = CafePhoto::query()->published()->reorder()->distinct()->pluck('category')->all();

        return collect(CafePhoto::CATEGORIES)
            ->filter(fn ($name, $slug) => in_array($slug, $used, true))
            ->map(fn ($name, $slug) => ['slug' => $slug, 'name' => $name])->values()->all();
    }

    /**
     * Makeup artists the customer can look up on Instagram before booking.
     *
     * @return list<array{id: int, name: string, instagram: string, url: string, specialty: string|null, photo: string|null}>
     */
    public static function makeupArtists(): array
    {
        return MakeupArtist::query()->active()->get()
            ->map(fn (MakeupArtist $artist) => [
                'id' => $artist->id,
                'name' => $artist->name,
                'instagram' => $artist->instagram,
                'url' => $artist->instagramUrl(),
                'specialty' => $artist->specialty,
                'photo' => Media::url($artist->photo_path),
            ])->all();
    }

    /**
     * @return list<array{id: int, question: string, answer: string}>
     */
    public static function faqs(): array
    {
        return Faq::query()->published()->get(['id', 'question', 'answer'])->toArray();
    }

    /**
     * @return list<array{id: int, name: string, rating: int, content: string, context: string|null}>
     */
    public static function testimonials(): array
    {
        return Testimonial::query()->published()->get()
            ->map(fn (Testimonial $item) => ['id' => $item->id, 'name' => $item->name, 'rating' => $item->rating, 'content' => $item->quote, 'context' => $item->context])
            ->all();
    }
}
