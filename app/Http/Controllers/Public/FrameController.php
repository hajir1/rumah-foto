<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Frame;
use App\Support\Catalog;
use Inertia\Inertia;
use Inertia\Response;

class FrameController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/frames', [
            'frames' => Catalog::frames(),
            'categories' => collect(Frame::CATEGORIES)->map(fn ($name, $slug) => ['slug' => $slug, 'name' => $name])->values(),
        ]);
    }
}
