<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Camp;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\Service;
use App\Models\Specialist;
use App\Services\AppointmentBookingService;
use Illuminate\Http\Request;

class PublicCatalogApiController extends Controller
{
    public function clinicProfile()
    {
        $branch = Branch::defaultBranch();
        $hours = ClinicHour::summary($branch?->id);

        return response()->json([
            'success' => true,
            'data' => [
                'name' => 'Maxcare Clinics',
                'tagline' => ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.'),
                'branch' => [
                    'code' => $branch?->code ?? 'RWP-HQ',
                    'address' => $branch?->address ?? ClinicSetting::getValue('address_street'),
                    'city' => $branch?->city ?? 'Rawalpindi',
                    'country_code' => $branch?->country_code ?? 'PK',
                    'latitude' => $branch?->latitude,
                    'longitude' => $branch?->longitude,
                    'timezone' => $branch?->timezone ?? 'Asia/Karachi',
                ],
                'contact' => [
                    'mobile' => ClinicSetting::getValue('phone_mobile'),
                    'whatsapp_digits' => ClinicSetting::whatsappDigits(),
                    'landline' => ClinicSetting::getValue('phone_landline'),
                    'email' => ClinicSetting::getValue('clinic_email', ClinicSetting::getValue('email_primary')),
                ],
                'operating_hours' => [
                    'open_summary' => $hours['open_summary'],
                    'closed_summary' => $hours['closed_summary'],
                    'schedule' => $hours['rows']->map(fn ($r) => [
                        'day_of_week' => $r->day_of_week,
                        'day_name' => $r->dayName(),
                        'is_closed' => (bool) $r->is_closed,
                        'open_time' => substr((string) $r->open_time, 0, 5),
                        'close_time' => substr((string) $r->close_time, 0, 5),
                    ])->values(),
                ],
            ],
            'meta' => ['timestamp' => now()->toIso8601String(), 'version' => '1.0'],
        ]);
    }

    public function services(Request $request)
    {
        $query = Service::with(['category:id,title,slug', 'faqs'])->publicVisible()->orderBy('display_order');

        if ($request->filled('category')) {
            $slug = $request->input('category');
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }
        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }
        if ($request->boolean('international')) {
            $query->where('is_international_eligible', true);
        }

        $items = $query->get()->map(fn (Service $s) => [
            'id' => $s->id,
            'title' => $s->title,
            'slug' => $s->slug,
            'category' => $s->category?->title,
            'short_description' => $s->short_description,
            'duration_minutes' => $s->duration_minutes,
            'price_type' => $s->price_type,
            'price_display' => $s->formattedPrice(),
            'intl_starting_usd' => $s->intl_starting_usd,
            'is_international_eligible' => $s->is_international_eligible,
            'url' => $s->category ? route('services.show', [$s->category->slug, $s->slug]) : null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => ['count' => $items->count(), 'version' => '1.0'],
        ]);
    }

    public function doctors()
    {
        $items = Specialist::with('services:id,title,slug')
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get()
            ->map(fn (Specialist $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'slug' => $d->slug,
                'title' => $d->title,
                'pmdc_number' => $d->pmdc_number,
                'qualification_summary' => $d->qualification_summary,
                'years_experience' => $d->years_experience,
                'accepts_international' => $d->accepts_international,
                'services' => $d->services->pluck('title'),
                'url' => route('doctors.show', $d->slug),
            ]);

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => ['count' => $items->count(), 'version' => '1.0'],
        ]);
    }

    public function camps()
    {
        $items = Camp::publicVisible()->withCount('registrations')->orderBy('start_date')->get()->map(fn (Camp $c) => [
            'code' => $c->code,
            'title' => $c->title,
            'camp_type' => $c->camp_type,
            'venue' => $c->venue_name,
            'city' => $c->city,
            'start_date' => $c->start_date?->toDateString(),
            'end_date' => $c->end_date?->toDateString(),
            'status' => $c->status,
            'registered_count' => $c->registrations_count,
            'max_capacity' => $c->max_capacity,
            'register_url' => route('camps.register', $c->slug),
        ]);

        return response()->json(['success' => true, 'data' => $items, 'meta' => ['version' => '1.0']]);
    }

    public function slots(Request $request, AppointmentBookingService $bookingService)
    {
        $request->validate([
            'date' => 'required|date',
            'service_id' => 'nullable|exists:services,id',
            'specialist_id' => 'nullable|exists:specialists,id',
        ]);

        $data = $bookingService->getAvailableSlots(
            $request->input('date'),
            $request->filled('specialist_id') ? (int) $request->input('specialist_id') : null,
            $request->filled('service_id') ? (int) $request->input('service_id') : null
        );

        return response()->json(['success' => true, 'data' => $data, 'meta' => ['version' => '1.0']]);
    }
}
