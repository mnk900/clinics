<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\MediaUploadService;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServiceAdminController extends Controller
{
    public function __construct(
        private readonly MediaUploadService $media
    ) {}

    public function index()
    {
        $services = Service::with(['category', 'specialists:id,name'])->orderBy('display_order')->latest()->paginate(15);
        $categories = ServiceCategory::orderBy('display_order')->get();
        $specialists = Specialist::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.services.index', compact('services', 'categories', 'specialists'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $baseSlug = Str::slug($validated['title']);
        $slug = $baseSlug;
        $counter = 2;
        while (Service::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $user = $request->user();
        $canAutoVerify = $user->can('content.verify_clinical') && $request->input('publish_status', 'published') === 'published';

        $payload = $this->buildPayload($request, $validated);
        $payload['slug'] = $slug;
        $payload['publish_status'] = $canAutoVerify ? 'published' : 'pending_review';
        $payload['verified_by'] = $canAutoVerify ? $user->id : null;
        $payload['verified_at'] = $canAutoVerify ? now() : null;
        $payload['created_by'] = $user->id;

        if ($request->hasFile('image')) {
            $payload['image_path'] = $this->media->storePublicImage($request->file('image'), 'services');
        }

        $service = Service::create($payload);

        if ($request->has('specialist_ids')) {
            $service->specialists()->sync($validated['specialist_ids'] ?? []);
        }

        AuditLogger::record('service_created', $service, null, ['title' => $service->title, 'publish_status' => $service->publish_status]);

        $msg = $canAutoVerify
            ? "Treatment '{$service->title}' created and published."
            : "Treatment '{$service->title}' saved as pending clinical review (unpublished until approved).";

        return back()->with('success', $msg);
    }

    public function update(Request $request, Service $service)
    {
        $validated = $request->validate($this->rules(true));

        $payload = $this->buildPayload($request, $validated, $service);
        $payload['updated_by'] = $request->user()->id;

        if ($request->filled('publish_status')) {
            $requested = $validated['publish_status'];
            if ($requested === 'published' && ! $request->user()->can('content.verify_clinical')) {
                $payload['publish_status'] = 'pending_review';
            } else {
                $payload['publish_status'] = $requested;
                if ($requested === 'published' && ! $service->verified_at) {
                    $payload['verified_by'] = $request->user()->id;
                    $payload['verified_at'] = now();
                }
            }
        }

        if ($request->hasFile('image')) {
            $payload['image_path'] = $this->media->storePublicImage($request->file('image'), 'services', $service->image_path);
        }

        $service->update($payload);

        if ($request->has('specialist_ids')) {
            $service->specialists()->sync($validated['specialist_ids'] ?? []);
        }

        AuditLogger::record('service_updated', $service, null, ['title' => $service->title, 'publish_status' => $service->publish_status]);

        return back()->with('success', "Treatment '{$service->title}' updated cleanly.");
    }

    public function verify(Request $request, Service $service)
    {
        $service->update([
            'publish_status' => 'published',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);
        AuditLogger::record('content_verified', $service, null, ['title' => $service->title]);

        return back()->with('success', "Treatment '{$service->title}' clinically verified and published.");
    }

    public function toggleStatus(Service $service)
    {
        $service->update(['is_active' => ! $service->is_active]);
        AuditLogger::record('service_toggled', $service, null, ['is_active' => $service->is_active]);

        return back()->with('success', "Treatment '{$service->title}' is now " . ($service->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function destroy(Service $service)
    {
        AuditLogger::record('service_archived', $service, null, ['title' => $service->title]);
        $service->delete();

        return back()->with('success', 'Treatment archived safely (historical appointments preserved).');
    }

    private function rules(bool $isUpdate = false): array
    {
        return [
            'category_id' => 'required|exists:service_categories,id',
            'title' => 'required|string|max:255',
            'short_description' => 'required|string|max:500',
            'full_details' => 'nullable|string',
            'conditions_addressed_text' => 'nullable|string',
            'patient_suitability' => 'nullable|string',
            'assessment_requirements' => 'nullable|string',
            'procedure_stages_text' => 'nullable|string',
            'expected_visits' => 'nullable|string|max:191',
            'risks_and_limitations' => 'nullable|string',
            'benefits_text' => 'nullable|string',
            'preparation_notes' => 'nullable|string',
            'aftercare_notes' => 'nullable|string',
            'recovery_timeline' => 'nullable|string|max:191',
            'duration_minutes' => 'required|integer|min:15|max:360',
            'price_type' => ($isUpdate ? 'nullable' : 'required') . '|in:fixed,starting_from,range,consultation_required,not_disclosed',
            'starting_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'intl_starting_usd' => 'nullable|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'image_alt_text' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url|max:500',
            'og_title' => 'nullable|string|max:191',
            'og_description' => 'nullable|string|max:320',
            'publish_status' => 'nullable|in:draft,pending_review,published',
            'is_international_eligible' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'specialist_ids' => 'nullable|array',
            'specialist_ids.*' => 'exists:specialists,id',
        ];
    }

    private function buildPayload(Request $request, array $validated, ?Service $existing = null): array
    {
        $priceType = $validated['price_type'] ?? $existing?->price_type ?? 'consultation_required';
        $hideNumeric = in_array($priceType, ['consultation_required', 'not_disclosed'], true);

        $parseLines = fn (?string $txt): ?array => ($lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $txt) ?: [])))) ? $lines : null;

        $payload = [
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'short_description' => $validated['short_description'],
            'full_details' => $validated['full_details'] ?? $existing?->full_details,
            'patient_suitability' => $validated['patient_suitability'] ?? $existing?->patient_suitability,
            'assessment_requirements' => $validated['assessment_requirements'] ?? $existing?->assessment_requirements,
            'expected_visits' => $validated['expected_visits'] ?? $existing?->expected_visits,
            'risks_and_limitations' => $validated['risks_and_limitations'] ?? $existing?->risks_and_limitations,
            'preparation_notes' => $validated['preparation_notes'] ?? $existing?->preparation_notes,
            'aftercare_notes' => $validated['aftercare_notes'] ?? $existing?->aftercare_notes,
            'recovery_timeline' => $validated['recovery_timeline'] ?? $existing?->recovery_timeline,
            'duration_minutes' => $validated['duration_minutes'],
            'price_type' => $priceType,
            'starting_price' => $hideNumeric ? null : (($validated['starting_price'] ?? 0) > 0 ? $validated['starting_price'] : null),
            'max_price' => $hideNumeric ? null : (($validated['max_price'] ?? 0) > 0 ? $validated['max_price'] : null),
            'intl_starting_usd' => $validated['intl_starting_usd'] ?? $existing?->intl_starting_usd,
            'image_alt_text' => $validated['image_alt_text'] ?? $existing?->image_alt_text,
            'meta_title' => $validated['meta_title'] ?? $existing?->meta_title,
            'meta_description' => $validated['meta_description'] ?? $existing?->meta_description,
            'canonical_url' => $validated['canonical_url'] ?? $existing?->canonical_url,
            'og_title' => $validated['og_title'] ?? $existing?->og_title,
            'og_description' => $validated['og_description'] ?? $existing?->og_description,
            'is_international_eligible' => $request->boolean('is_international_eligible'),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ];

        if (array_key_exists('benefits_text', $validated)) {
            $payload['benefits_json'] = $parseLines($validated['benefits_text']);
        }
        if (array_key_exists('conditions_addressed_text', $validated)) {
            $payload['conditions_addressed_json'] = $parseLines($validated['conditions_addressed_text']);
        }
        if (array_key_exists('procedure_stages_text', $validated)) {
            $payload['procedure_stages_json'] = $parseLines($validated['procedure_stages_text']);
        }

        return $payload;
    }
}
