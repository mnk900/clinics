<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\MediaUploadService;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Specialist;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DoctorAdminController extends Controller
{
    public function __construct(
        private readonly MediaUploadService $media
    ) {}

    public function index()
    {
        $specialists = Specialist::with('services:id,title')->orderBy('display_order')->latest()->get();
        $services = Service::where('is_active', true)->orderBy('title')->get(['id', 'title']);

        return view('admin.doctors.index', compact('specialists', 'services'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $counter = 2;
        while (Specialist::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $avatarPath = 'images/doctors/dr-farhan.svg';
        if ($request->hasFile('avatar')) {
            $avatarPath = $this->media->storePublicImage($request->file('avatar'), 'doctors');
        }

        $user = $request->user();
        $canAutoVerify = $user->can('content.verify_clinical') && $request->input('publish_status', 'pending_review') === 'published';

        $areas = $this->parseLines($validated['areas_of_practice_text'] ?? null);

        $specialist = Specialist::create([
            'primary_branch_id' => Branch::defaultBranch()?->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'title' => $validated['title'],
            'specialization' => $validated['specialization'] ?? null,
            'pmdc_number' => $validated['pmdc_number'] ?? null,
            'qualification_summary' => $validated['qualification_summary'],
            'verified_credentials' => $validated['verified_credentials'] ?? null,
            'areas_of_practice_json' => $areas,
            'years_experience' => $validated['years_experience'] ?? null,
            'availability_summary' => $validated['availability_summary'] ?? null,
            'appointment_url' => $validated['appointment_url'] ?? null,
            'consultation_fee' => $validated['consultation_fee'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'avatar_path' => $avatarPath,
            'avatar_alt_text' => $validated['avatar_alt_text'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'accepts_international' => $request->boolean('accepts_international', true),
            'is_active' => $request->boolean('is_active', true),
            'publish_status' => $canAutoVerify ? 'published' : 'pending_review',
            'verified_by' => $canAutoVerify ? $user->id : null,
            'verified_at' => $canAutoVerify ? now() : null,
        ]);

        if (! empty($validated['service_ids'])) {
            $specialist->services()->sync($validated['service_ids']);
        }

        AuditLogger::record('specialist_created', $specialist, null, ['name' => $specialist->name, 'publish_status' => $specialist->publish_status]);

        $msg = $canAutoVerify
            ? "Specialist profile '{$specialist->name}' created and published."
            : "Specialist profile '{$specialist->name}' saved as pending clinical verification (unpublished until approved).";

        return back()->with('success', $msg);
    }

    public function update(Request $request, Specialist $specialist)
    {
        $validated = $request->validate($this->rules($specialist->id));

        $payload = [
            'name' => $validated['name'],
            'title' => $validated['title'],
            'specialization' => $validated['specialization'] ?? $specialist->specialization,
            'pmdc_number' => $validated['pmdc_number'] ?? null,
            'qualification_summary' => $validated['qualification_summary'],
            'verified_credentials' => $validated['verified_credentials'] ?? $specialist->verified_credentials,
            'years_experience' => $validated['years_experience'] ?? null,
            'availability_summary' => $validated['availability_summary'] ?? $specialist->availability_summary,
            'appointment_url' => $validated['appointment_url'] ?? null,
            'consultation_fee' => $validated['consultation_fee'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'avatar_alt_text' => $validated['avatar_alt_text'] ?? $specialist->avatar_alt_text,
            'meta_title' => $validated['meta_title'] ?? $specialist->meta_title,
            'meta_description' => $validated['meta_description'] ?? $specialist->meta_description,
            'canonical_url' => $validated['canonical_url'] ?? $specialist->canonical_url,
            'og_title' => $validated['og_title'] ?? $specialist->og_title,
            'og_description' => $validated['og_description'] ?? $specialist->og_description,
            'accepts_international' => $request->boolean('accepts_international'),
            'is_active' => $request->boolean('is_active'),
        ];

        if (array_key_exists('areas_of_practice_text', $validated)) {
            $payload['areas_of_practice_json'] = $this->parseLines($validated['areas_of_practice_text']);
        }

        if ($request->filled('publish_status')) {
            $requested = $validated['publish_status'];
            if ($requested === 'published' && ! $request->user()->can('content.verify_clinical')) {
                $payload['publish_status'] = 'pending_review';
            } else {
                $payload['publish_status'] = $requested;
                if ($requested === 'published' && ! $specialist->verified_at) {
                    $payload['verified_by'] = $request->user()->id;
                    $payload['verified_at'] = now();
                }
            }
        }

        if ($request->hasFile('avatar')) {
            $payload['avatar_path'] = $this->media->storePublicImage($request->file('avatar'), 'doctors', $specialist->avatar_path);
        }

        $specialist->update($payload);
        if ($request->has('service_ids')) {
            $specialist->services()->sync($validated['service_ids'] ?? []);
        }

        AuditLogger::record('specialist_updated', $specialist, null, ['name' => $specialist->name, 'publish_status' => $specialist->publish_status]);

        return back()->with('success', "Doctor profile '{$specialist->name}' updated successfully.");
    }

    public function verify(Request $request, Specialist $specialist)
    {
        $specialist->update([
            'publish_status' => 'published',
            'is_active' => true,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);
        AuditLogger::record('specialist_verified', $specialist, null, ['name' => $specialist->name]);

        return back()->with('success', "Doctor profile '{$specialist->name}' verified and published.");
    }

    public function toggleStatus(Specialist $specialist)
    {
        $specialist->update(['is_active' => ! $specialist->is_active]);
        AuditLogger::record('specialist_toggled', $specialist, null, ['is_active' => $specialist->is_active]);

        return back()->with('success', "Doctor '{$specialist->name}' is now " . ($specialist->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function destroy(Specialist $specialist)
    {
        AuditLogger::record('specialist_archived', $specialist, null, ['name' => $specialist->name]);
        $specialist->delete();

        return back()->with('success', 'Doctor profile archived safely.');
    }

    private function rules(?int $ignoreId = null): array
    {
        $pmdcRule = 'nullable|string|max:50|unique:specialists,pmdc_number' . ($ignoreId ? ',' . $ignoreId : '');

        return [
            'name' => 'required|string|max:150',
            'title' => 'required|string|max:191',
            'specialization' => 'nullable|string|max:191',
            'pmdc_number' => $pmdcRule,
            'qualification_summary' => 'required|string|max:255',
            'verified_credentials' => 'nullable|string|max:2000',
            'areas_of_practice_text' => 'nullable|string|max:2000',
            'years_experience' => 'nullable|integer|min:0|max:60',
            'availability_summary' => 'nullable|string|max:255',
            'appointment_url' => 'nullable|url|max:500',
            'consultation_fee' => 'nullable|numeric|min:0',
            'bio' => 'nullable|string|max:3000',
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'avatar_alt_text' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url|max:500',
            'og_title' => 'nullable|string|max:191',
            'og_description' => 'nullable|string|max:320',
            'publish_status' => 'nullable|in:draft,pending_review,published',
            'accepts_international' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'service_ids' => 'nullable|array',
            'service_ids.*' => 'exists:services,id',
        ];
    }

    private function parseLines(?string $txt): ?array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $txt) ?: [])));

        return ! empty($lines) ? $lines : null;
    }
}
