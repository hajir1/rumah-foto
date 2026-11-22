<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Catalog;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/home', [
            'services' => Catalog::services(featuredOnly: true),
            'gallery' => Catalog::gallery(),
            'promos' => [
                'frames' => array_slice(Catalog::frames(featuredOnly: true), 0, 4),
                'cafe' => array_slice(Catalog::cafePhotos(featuredOnly: true), 0, 4),
            ],
        ]);
    }
}
