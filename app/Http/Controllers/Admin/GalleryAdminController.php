<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BeforeAfterCase;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GalleryAdminController extends Controller
{
    public function index()
    {
        $cases = BeforeAfterCase::with('service')->latest()->get();
        $services = Service::where('is_active', true)->get();

        return view('admin.gallery.index', compact('cases', 'services'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'service_id' => 'nullable|exists:services,id',
            'case_summary' => 'required|string',
            'before_image' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
            'after_image' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
            'is_published' => 'boolean',
        ]);

        $validated['is_published'] = $request->has('is_published');
        $validated['before_image_path'] = 'images/cases/hair-before.svg';
        $validated['after_image_path'] = 'images/cases/hair-after.svg';

        if ($request->hasFile('before_image')) {
            $file = $request->file('before_image');
            $filename = time() . '_before_' . Str::slug($file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/gallery'), $filename);
            $validated['before_image_path'] = 'uploads/gallery/' . $filename;
        }

        if ($request->hasFile('after_image')) {
            $file = $request->file('after_image');
            $filename = time() . '_after_' . Str::slug($file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/gallery'), $filename);
            $validated['after_image_path'] = 'uploads/gallery/' . $filename;
        }

        unset($validated['before_image'], $validated['after_image']);

        BeforeAfterCase::create($validated);

        return back()->with('success', 'Clinical Before/After transformation case created successfully.');
    }

    public function update(Request $request, BeforeAfterCase $beforeAfterCase)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'service_id' => 'nullable|exists:services,id',
            'case_summary' => 'required|string',
            'before_image' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
            'after_image' => 'nullable|image|mimes:jpeg,jpg,png,webp,svg|max:4096',
            'is_published' => 'boolean',
        ]);

        $validated['is_published'] = $request->has('is_published');

        if ($request->hasFile('before_image')) {
            $file = $request->file('before_image');
            $filename = time() . '_before_' . Str::slug($file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/gallery'), $filename);
            $validated['before_image_path'] = 'uploads/gallery/' . $filename;
        }

        if ($request->hasFile('after_image')) {
            $file = $request->file('after_image');
            $filename = time() . '_after_' . Str::slug($file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/gallery'), $filename);
            $validated['after_image_path'] = 'uploads/gallery/' . $filename;
        }

        unset($validated['before_image'], $validated['after_image']);

        $beforeAfterCase->update($validated);

        return back()->with('success', "Transformation case '{$beforeAfterCase->title}' updated successfully.");
    }

    public function toggleStatus(BeforeAfterCase $beforeAfterCase)
    {
        $beforeAfterCase->update(['is_published' => !$beforeAfterCase->is_published]);
        $statusText = $beforeAfterCase->is_published ? 'Published' : 'Unpublished (Draft)';

        return back()->with('success', "Transformation case status is now {$statusText}.");
    }

    public function destroy(BeforeAfterCase $beforeAfterCase)
    {
        $beforeAfterCase->delete();

        return back()->with('success', 'Transformation case deleted.');
    }
}
