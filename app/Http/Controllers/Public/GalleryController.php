<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Catalog;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/gallery', [
            'categories' => Catalog::galleryCategories(),
            'items' => Catalog::gallery(),
        ]);
    }
}
