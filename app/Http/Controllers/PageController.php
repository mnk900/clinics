<?php

namespace App\Http\Controllers;

use App\Models\BeforeAfterCase;
use App\Models\CmsPage;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function about()
    {
        $page = CmsPage::published()->where('slug', 'about-maxcare')->first();
        $categories = ServiceCategory::where('is_active', true)->orderBy('display_order')->get();
        $specialists = Specialist::publicVisible()->orderBy('display_order')->take(4)->get();

        return view('pages.about', compact('page', 'categories', 'specialists'));
    }

    public function legal(string $slug)
    {
        $page = CmsPage::published()->where('slug', $slug)->firstOrFail();

        return view('pages.cms', compact('page'));
    }

    public function transformations(Request $request)
    {
        $selectedCategory = trim((string) $request->input('category', ''));
        $categories = ServiceCategory::where('is_active', true)->orderBy('display_order')->get();

        $query = BeforeAfterCase::with(['service.category', 'category', 'specialist'])
            ->publicVisible()
            ->orderBy('display_order');

        if ($selectedCategory !== '') {
            $query->where(function ($q) use ($selectedCategory) {
                $q->whereHas('category', fn ($c) => $c->where('slug', $selectedCategory))
                    ->orWhereHas('service.category', fn ($c) => $c->where('slug', $selectedCategory));
            });
        }

        $cases = $query->get();

        return view('pages.transformations', compact('cases', 'categories', 'selectedCategory'));
    }

    public function testimonials(Request $request)
    {
        $selectedSource = trim((string) $request->input('source', ''));
        $selectedService = $request->integer('service_id') ?: null;

        $query = Testimonial::with('service')->published()->latest();

        if ($selectedSource !== '' && in_array($selectedSource, ['verified_visit', 'google', 'international'], true)) {
            $query->where('source', $selectedSource);
        }
        if ($selectedService) {
            $query->where('service_id', $selectedService);
        }

        $testimonials = $query->paginate(12)->withQueryString();
        $services = Service::publicVisible()->orderBy('title')->get(['id', 'title']);

        return view('pages.testimonials', compact('testimonials', 'services', 'selectedSource', 'selectedService'));
    }

    public function contact()
    {
        $services = Service::publicVisible()->orderBy('title')->get();

        return view('pages.contact', compact('services'));
    }
}
