<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServiceAdminController extends Controller
{
    public function index()
    {
        $services = Service::with('category')->latest()->paginate(15);
        $categories = ServiceCategory::all();

        return view('admin.services.index', compact('services', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:service_categories,id',
            'title' => 'required|string|max:255',
            'short_description' => 'required|string|max:500',
            'full_details' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:15|max:360',
            'starting_price' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(4);
        $validated['is_featured'] = $request->has('is_featured');
        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . Str::slug($file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/services'), $filename);
            $validated['image_path'] = 'uploads/services/' . $filename;
        }
        unset($validated['image']);

        Service::create($validated);

        return back()->with('success', 'Medical treatment service added successfully with image.');
    }

    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:service_categories,id',
            'title' => 'required|string|max:255',
            'short_description' => 'required|string|max:500',
            'full_details' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:15|max:360',
            'starting_price' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['is_featured'] = $request->has('is_featured');
        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . Str::slug($file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/services'), $filename);
            $validated['image_path'] = 'uploads/services/' . $filename;
        }
        unset($validated['image']);

        $service->update($validated);

        return back()->with('success', "Treatment service '{$service->title}' updated successfully.");
    }

    public function toggleStatus(Service $service)
    {
        $service->update(['is_active' => !$service->is_active]);
        $statusText = $service->is_active ? 'Activated' : 'Deactivated';

        return back()->with('success', "Service '{$service->title}' is now {$statusText}.");
    }

    public function destroy(Service $service)
    {
        $service->delete();

        return back()->with('success', 'Treatment service deleted.');
    }
}
