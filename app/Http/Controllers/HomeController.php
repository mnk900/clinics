<?php

namespace App\Http\Controllers;

use App\Models\BeforeAfterCase;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;

class HomeController extends Controller
{
    public function index()
    {
        $categories = ServiceCategory::with(['services' => function ($q) {
            $q->where('is_active', true);
        }])->where('is_active', true)->get();

        $featuredServices = Service::with('category')->where('is_featured', true)->where('is_active', true)->take(6)->get();

        $specialists = Specialist::where('is_active', true)->get();

        $cases = BeforeAfterCase::with('service')->where('is_published', true)->get();

        return view('home', compact('categories', 'featuredServices', 'specialists', 'cases'));
    }
}
