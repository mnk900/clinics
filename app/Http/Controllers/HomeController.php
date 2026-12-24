<?php

namespace App\Http\Controllers;

use App\Models\BeforeAfterCase;
use App\Models\Camp;
use App\Models\Faq;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\Testimonial;

class HomeController extends Controller
{
    public function index()
    {
        $categories = ServiceCategory::with(['services' => function ($q) {
            $q->publicVisible()->orderBy('display_order');
        }])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->filter(fn ($cat) => $cat->services->isNotEmpty())
            ->values();

        $featuredServices = Service::with('category')
            ->publicVisible()
            ->where('is_featured', true)
            ->orderBy('display_order')
            ->take(6)
            ->get();

        $specialists = Specialist::with('services.category')
            ->publicVisible()
            ->orderBy('display_order')
            ->get();

        $cases = BeforeAfterCase::with(['service', 'specialist'])
            ->publicVisible()
            ->orderBy('display_order')
            ->take(6)
            ->get();

        $testimonials = Testimonial::with('service')
            ->published()
            ->latest()
            ->take(6)
            ->get();

        $upcomingCamps = Camp::publicVisible()
            ->whereIn('status', ['published', 'registration_open', 'active'])
            ->orderBy('start_date')
            ->take(3)
            ->get();

        $faqs = Faq::published()->where('scope', 'general')->take(6)->get();

        return view('home', compact(
            'categories',
            'featuredServices',
            'specialists',
            'cases',
            'testimonials',
            'upcomingCamps',
            'faqs'
        ));
    }
}
