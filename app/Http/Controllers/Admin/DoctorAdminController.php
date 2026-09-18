<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Specialist;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DoctorAdminController extends Controller
{
    public function index()
    {
        $specialists = Specialist::latest()->get();

        return view('admin.doctors.index', compact('specialists'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'qualification_summary' => 'required|string|max:255',
            'bio' => 'nullable|string',
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
            'is_active' => 'boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']) . '-' . Str::random(4);
        $validated['is_active'] = $request->has('is_active');
        $validated['avatar_path'] = 'images/doctors/dr-farhan.svg';

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = time() . '_' . Str::slug($file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/doctors'), $filename);
            $validated['avatar_path'] = 'uploads/doctors/' . $filename;
        }
        unset($validated['avatar']);

        Specialist::create($validated);

        return back()->with('success', 'Doctor profile created successfully with custom avatar.');
    }

    public function update(Request $request, Specialist $specialist)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'qualification_summary' => 'required|string|max:255',
            'bio' => 'nullable|string',
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = time() . '_' . Str::slug($file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/doctors'), $filename);
            $validated['avatar_path'] = 'uploads/doctors/' . $filename;
        }
        unset($validated['avatar']);

        $specialist->update($validated);

        return back()->with('success', "Doctor profile '{$specialist->name}' updated successfully.");
    }

    public function toggleStatus(Specialist $specialist)
    {
        $specialist->update(['is_active' => !$specialist->is_active]);
        $statusText = $specialist->is_active ? 'Activated' : 'Deactivated';

        return back()->with('success', "Doctor '{$specialist->name}' clinical status is now {$statusText}.");
    }

    public function destroy(Specialist $specialist)
    {
        $specialist->delete();

        return back()->with('success', 'Doctor profile removed.');
    }
}
