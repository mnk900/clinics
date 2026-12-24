<?php

namespace App\Http\Controllers;

use App\Models\Specialist;

class DoctorController extends Controller
{
    public function index()
    {
        $specialists = Specialist::with(['services' => fn ($q) => $q->publicVisible()])
            ->publicVisible()
            ->orderBy('display_order')
            ->get();

        return view('doctors.index', compact('specialists'));
    }

    public function show(string $slug)
    {
        $specialist = Specialist::with([
            'services' => fn ($q) => $q->publicVisible()->with('category'),
            'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week'),
        ])
            ->where('slug', $slug)
            ->publicVisible()
            ->firstOrFail();

        return view('doctors.show', compact('specialist'));
    }
}
