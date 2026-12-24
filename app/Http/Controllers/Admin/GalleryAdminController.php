<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\MediaUploadService;
use App\Domain\Identity\PatientIdentityService;
use App\Http\Controllers\Controller;
use App\Models\BeforeAfterCase;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryAdminController extends Controller
{
    public function __construct(
        private readonly MediaUploadService $media,
        private readonly PatientIdentityService $patientIdentity,
    ) {}

    public function index()
    {
        $cases = BeforeAfterCase::with(['service', 'category', 'specialist', 'consent'])->latest()->get();
        $categories = ServiceCategory::orderBy('display_order')->get();
        $services = Service::where('is_active', true)->orderBy('title')->get();
        $specialists = Specialist::where('is_active', true)->orderBy('name')->get();
        $patients = Patient::orderBy('full_name')->take(100)->get(['id', 'mrn', 'full_name']);

        return view('admin.gallery.index', compact('cases', 'categories', 'services', 'specialists', 'patients'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'service_category_id' => 'nullable|exists:service_categories,id',
            'service_id' => 'nullable|exists:services,id',
            'specialist_id' => 'nullable|exists:specialists,id',
            'patient_id' => 'nullable|exists:patients,id',
            'photo_consent_confirmed' => 'nullable|boolean',
            'treatment_timeline' => 'nullable|string|max:150',
            'case_summary' => 'required|string|max:2000',
            'before_image' => 'required|image|mimes:jpeg,jpg,png,webp|max:6144',
            'after_image' => 'required|image|mimes:jpeg,jpg,png,webp|max:6144',
            'before_alt_text' => 'nullable|string|max:255',
            'after_alt_text' => 'nullable|string|max:255',
            'is_published' => 'nullable|boolean',
        ]);

        $consentId = null;
        if ($request->boolean('photo_consent_confirmed') && ! empty($validated['patient_id'])) {
            $patient = Patient::find($validated['patient_id']);
            if ($patient) {
                $consent = $this->patientIdentity->recordConsent($patient, 'photo_publication', '2026.1', BeforeAfterCase::class);
                $consentId = $consent->id;
            }
        }

        // Auto-infer treatment category from selected service if not explicitly chosen
        $categoryId = $validated['service_category_id'] ?? null;
        if (! $categoryId && ! empty($validated['service_id'])) {
            $categoryId = Service::where('id', $validated['service_id'])->value('category_id');
        }

        // Store secure private originals AND optimized public display copies
        $beforeStored = $this->media->storeTransformationImage($request->file('before_image'));
        $afterStored = $this->media->storeTransformationImage($request->file('after_image'));

        $user = $request->user();
        $canVerify = $user->can('content.verify_clinical');
        $wantsPublish = $request->boolean('is_published');

        // Written Consent + Clinical Verification Gate
        $publishAllowed = $wantsPublish && $consentId !== null && $canVerify;

        $case = BeforeAfterCase::create([
            'title' => $validated['title'],
            'service_category_id' => $categoryId,
            'service_id' => $validated['service_id'] ?? null,
            'specialist_id' => $validated['specialist_id'] ?? null,
            'patient_consent_id' => $consentId,
            'treatment_timeline' => $validated['treatment_timeline'] ?? null,
            'case_summary' => $validated['case_summary'],
            'before_image_path' => $beforeStored['public_path'],
            'after_image_path' => $afterStored['public_path'],
            'original_before_path' => $beforeStored['original_path'],
            'original_after_path' => $afterStored['original_path'],
            'before_alt_text' => $validated['before_alt_text'] ?? null,
            'after_alt_text' => $validated['after_alt_text'] ?? null,
            'is_published' => $publishAllowed,
            'publish_status' => $publishAllowed ? 'published' : ($consentId ? 'pending_review' : 'draft'),
            'verified_by' => $publishAllowed ? $user->id : null,
            'verified_at' => $publishAllowed ? now() : null,
        ]);

        AuditLogger::record('gallery_case_created', $case, null, ['publish_status' => $case->publish_status, 'has_consent' => (bool) $consentId]);

        $msg = $publishAllowed
            ? 'Clinical case published with verified written patient consent and private original archiving.'
            : 'Clinical case saved as draft/pending review (requires written patient consent and clinical sign-off before publishing).';

        return back()->with('success', $msg);
    }

    public function update(Request $request, BeforeAfterCase $beforeAfterCase)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'service_category_id' => 'nullable|exists:service_categories,id',
            'service_id' => 'nullable|exists:services,id',
            'specialist_id' => 'nullable|exists:specialists,id',
            'treatment_timeline' => 'nullable|string|max:150',
            'case_summary' => 'required|string|max:2000',
            'before_alt_text' => 'nullable|string|max:255',
            'after_alt_text' => 'nullable|string|max:255',
            'before_image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:6144',
            'after_image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:6144',
        ]);

        if ($request->hasFile('before_image')) {
            $stored = $this->media->storeTransformationImage(
                $request->file('before_image'),
                $beforeAfterCase->before_image_path,
                $beforeAfterCase->original_before_path
            );
            $validated['before_image_path'] = $stored['public_path'];
            $validated['original_before_path'] = $stored['original_path'];
        }
        if ($request->hasFile('after_image')) {
            $stored = $this->media->storeTransformationImage(
                $request->file('after_image'),
                $beforeAfterCase->after_image_path,
                $beforeAfterCase->original_after_path
            );
            $validated['after_image_path'] = $stored['public_path'];
            $validated['original_after_path'] = $stored['original_path'];
        }

        unset($validated['before_image'], $validated['after_image']);
        $beforeAfterCase->update($validated);
        AuditLogger::record('gallery_case_updated', $beforeAfterCase);

        return back()->with('success', "Transformation case '{$beforeAfterCase->title}' updated.");
    }

    public function verifyAndPublish(Request $request, BeforeAfterCase $beforeAfterCase)
    {
        if (! $beforeAfterCase->hasActiveConsent()) {
            return back()->withErrors(['consent' => 'Cannot publish clinical before/after photos without active written patient photo consent.']);
        }

        $beforeAfterCase->update([
            'is_published' => true,
            'publish_status' => 'published',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        AuditLogger::record('content_verified', $beforeAfterCase, null, ['type' => 'before_after_case']);

        return back()->with('success', "Transformation case '{$beforeAfterCase->title}' clinically verified and published.");
    }

    /**
     * Consent Withdrawal Handler:
     * Immediately revokes patient photo consent, unpublishes the case, removes public display copies,
     * and records an immutable compliance audit entry.
     */
    public function withdrawConsent(Request $request, BeforeAfterCase $beforeAfterCase)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $reason = $validated['reason'] ?: 'Patient withdrew photography publication consent';

        if ($beforeAfterCase->consent) {
            $beforeAfterCase->consent->update([
                'revoked_at' => now(),
            ]);
        }

        // Remove public display files immediately so they are no longer web-accessible
        $this->media->deletePublicImage($beforeAfterCase->before_image_path);
        $this->media->deletePublicImage($beforeAfterCase->after_image_path);

        $beforeAfterCase->update([
            'is_published' => false,
            'publish_status' => 'consent_withdrawn',
            'consent_withdrawn_at' => now(),
            'consent_withdrawn_by' => $request->user()->id,
            'consent_withdrawal_reason' => $reason,
        ]);

        AuditLogger::record('transformation_consent_withdrawn', $beforeAfterCase, null, [
            'reason' => $reason,
            'patient_consent_id' => $beforeAfterCase->patient_consent_id,
        ]);

        return back()->with('success', "Consent withdrawn for '{$beforeAfterCase->title}'. Case unpublished and public display images removed immediately.");
    }

    public function downloadOriginal(BeforeAfterCase $beforeAfterCase, string $side)
    {
        $path = $side === 'after' ? $beforeAfterCase->original_after_path : $beforeAfterCase->original_before_path;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Secure original image not found.');
        }

        AuditLogger::record('transformation_original_downloaded', $beforeAfterCase, null, ['side' => $side]);

        return Storage::disk('local')->download($path, "case-{$beforeAfterCase->id}-{$side}." . pathinfo($path, PATHINFO_EXTENSION));
    }

    public function toggleStatus(BeforeAfterCase $beforeAfterCase)
    {
        if (! $beforeAfterCase->is_published && (! $beforeAfterCase->hasActiveConsent() || ! $beforeAfterCase->verified_at)) {
            return back()->withErrors(['consent' => 'Case requires active written patient consent and clinical verification before publishing.']);
        }

        $next = ! $beforeAfterCase->is_published;
        $beforeAfterCase->update([
            'is_published' => $next,
            'publish_status' => $next ? 'published' : 'draft',
        ]);

        return back()->with('success', 'Transformation case status updated.');
    }

    public function destroy(BeforeAfterCase $beforeAfterCase)
    {
        $this->media->deletePublicImage($beforeAfterCase->before_image_path);
        $this->media->deletePublicImage($beforeAfterCase->after_image_path);
        AuditLogger::record('gallery_case_deleted', $beforeAfterCase);
        $beforeAfterCase->delete();

        return back()->with('success', 'Transformation case archived.');
    }
}
