<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\BeforeAfterCase;
use App\Models\Camp;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\InternationalCase;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DesignPreviewController extends Controller
{
    public function system()
    {
        $sampleServices = Service::with('category')->publicVisible()->take(4)->get();
        $sampleSpecialists = Specialist::where('is_active', true)->take(3)->get();

        return view('design_preview.system', compact('sampleServices', 'sampleSpecialists'));
    }

    public function homepage()
    {
        $categories = ServiceCategory::with(['services' => fn ($q) => $q->publicVisible()->orderBy('display_order')])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->filter(fn ($c) => $c->services->isNotEmpty())
            ->values();

        $featuredServices = Service::with('category')
            ->publicVisible()
            ->where('is_featured', true)
            ->orderBy('display_order')
            ->take(6)
            ->get();

        $specialists = Specialist::with('services')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        $cases = BeforeAfterCase::with(['service', 'specialist'])
            ->publicVisible()
            ->orderBy('display_order')
            ->take(3)
            ->get();

        $testimonials = Testimonial::published()->latest()->take(3)->get();
        $upcomingCamps = Camp::publicVisible()->withCount('registrations')->orderBy('start_date')->take(3)->get();
        $faqs = Faq::published()->whereIn('scope', ['general', 'international'])->take(6)->get();

        return view('design_preview.homepage', compact(
            'categories',
            'featuredServices',
            'specialists',
            'cases',
            'testimonials',
            'upcomingCamps',
            'faqs'
        ));
    }

    public function admin(Request $request)
    {
        $query = Appointment::with(['patient', 'service', 'specialist']);

        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('reference_no', 'like', "%{$q}%")
                    ->orWhere('patient_name', 'like', "%{$q}%")
                    ->orWhere('patient_phone', 'like', "%{$q}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $appointments = $query->latest('appointment_date')->take(10)->get();

        $kpis = [
            'appointments' => Appointment::count(),
            'patients' => Patient::count(),
            'enquiries' => Inquiry::whereIn('status', ['new', 'assigned', 'in_progress'])->count(),
            'international' => InternationalCase::count(),
            'camps' => Camp::whereIn('status', ['published', 'registration_open', 'active'])->count(),
        ];

        $statusBreakdown = Appointment::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $categoryBreakdown = ServiceCategory::withCount('services')->get()->pluck('services_count', 'title')->toArray();

        return view('design_preview.admin', compact('appointments', 'kpis', 'statusBreakdown', 'categoryBreakdown'));
    }
}
