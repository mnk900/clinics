<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_name' => 'required|string|max:255',
            'patient_phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'service_id' => 'nullable|exists:services,id',
            'message' => 'nullable|string|max:1000',
        ]);

        Inquiry::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Thank you for reaching out! Our Rawalpindi reception team will contact you shortly.'
        ]);
    }
}
