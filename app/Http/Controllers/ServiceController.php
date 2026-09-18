<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;

class ServiceController extends Controller
{
    public function index()
    {
        $categories = ServiceCategory::with(['services' => function ($q) {
            $q->where('is_active', true);
        }])->where('is_active', true)->get();
        return view('services.index', compact('categories'));
    }

    public function category(string $categorySlug)
    {
        $category = ServiceCategory::with(['services' => function ($q) {
            $q->where('is_active', true);
        }])->where('slug', $categorySlug)->where('is_active', true)->firstOrFail();
        return view('services.category', compact('category'));
    }

    public function show(string $categorySlug, string $serviceSlug)
    {
        $category = ServiceCategory::where('slug', $categorySlug)->where('is_active', true)->firstOrFail();
        $service = Service::where('category_id', $category->id)->where('slug', $serviceSlug)->where('is_active', true)->firstOrFail();
        $specialists = Specialist::where('is_active', true)->get();
        
        $relatedServices = Service::where('category_id', $category->id)->where('id', '!=', $service->id)->where('is_active', true)->take(3)->get();

        return view('services.show', compact('category', 'service', 'specialists', 'relatedServices'));
    }
}
