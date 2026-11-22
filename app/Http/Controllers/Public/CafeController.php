<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Catalog;
use Inertia\Inertia;
use Inertia\Response;

class CafeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/cafe', [
            'photos' => Catalog::cafePhotos(),
            'categories' => Catalog::cafeCategories(),
        ]);
    }
}
