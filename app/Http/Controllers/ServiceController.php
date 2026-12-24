<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));

        $categories = ServiceCategory::with(['services' => function ($q) use ($search) {
            $q->publicVisible()->orderBy('display_order');
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('short_description', 'like', "%{$search}%");
                });
            }
        }])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->filter(fn ($cat) => $cat->services->isNotEmpty())
            ->values();

        return view('services.index', compact('categories', 'search'));
    }

    public function category(string|ServiceCategory $category)
    {
        $slug = $category instanceof ServiceCategory ? $category->slug : $category;

        $categoryModel = ServiceCategory::with(['services' => function ($q) {
            $q->publicVisible()->orderBy('display_order');
        }])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('services.category', ['category' => $categoryModel]);
    }

    public function show(string $categorySlug, string $serviceSlug)
    {
        $category = ServiceCategory::where('slug', $categorySlug)->where('is_active', true)->firstOrFail();
        $service = Service::with([
            'specialists' => fn ($q) => $q->publicVisible()->orderBy('display_order'),
            'faqs',
        ])
            ->where('category_id', $category->id)
            ->where('slug', $serviceSlug)
            ->publicVisible()
            ->firstOrFail();

        $specialists = $service->specialists;

        $relatedServices = Service::where('category_id', $category->id)
            ->where('id', '!=', $service->id)
            ->publicVisible()
            ->orderBy('display_order')
            ->take(3)
            ->get();

        return view('services.show', compact('category', 'service', 'specialists', 'relatedServices'));
    }
}
