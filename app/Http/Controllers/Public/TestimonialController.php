<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Catalog;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/testimonials', [
            'testimonials' => Catalog::testimonials(),
        ]);
    }
}
