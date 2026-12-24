<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Models\CmsPageRevision;
use App\Models\Faq;
use App\Models\SeoRedirect;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CmsAdminController extends Controller
{
    public function index()
    {
        $pages = CmsPage::orderBy('page_type')->orderBy('title')->get();
        $categories = ServiceCategory::orderBy('display_order')->get();
        $services = Service::orderBy('title')->get(['id', 'title']);
        $testimonials = Testimonial::with('service:id,title')->latest()->get();
        $faqs = Faq::with('service:id,title')->orderBy('scope')->orderBy('display_order')->get();
        $redirects = SeoRedirect::latest()->get();

        return view('admin.cms.index', compact('pages', 'categories', 'services', 'testimonials', 'faqs', 'redirects'));
    }

    public function specialties()
    {
        $categories = ServiceCategory::withCount('services')->orderBy('display_order')->get();

        return view('admin.cms.specialties', compact('categories'));
    }

    public function testimonials()
    {
        $testimonials = Testimonial::with('service:id,title')->latest()->paginate(20);
        $services = Service::orderBy('title')->get(['id', 'title']);

        return view('admin.cms.testimonials', compact('testimonials', 'services'));
    }

    public function updatePage(Request $request, CmsPage $cmsPage)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:191',
            'version' => 'required|string|max:20',
            'body_html' => 'required|string',
            'publish_status' => 'nullable|in:draft,pending_review,published',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url|max:500',
            'og_title' => 'nullable|string|max:191',
            'og_description' => 'nullable|string|max:320',
            'change_notes' => 'nullable|string|max:255',
        ]);

        CmsPageRevision::create([
            'cms_page_id' => $cmsPage->id,
            'version' => $cmsPage->version,
            'title' => $cmsPage->title,
            'body_html' => $cmsPage->body_html,
            'changed_by' => $request->user()->id,
            'change_notes' => $validated['change_notes'] ?? 'Updated page content',
            'created_at' => now(),
        ]);

        $publishStatus = $validated['publish_status'] ?? $cmsPage->publish_status;
        if ($publishStatus === 'published' && ! $request->user()->canAny(['cms.pages.publish', 'content.verify_clinical'])) {
            $publishStatus = 'pending_review';
        }

        $cmsPage->update([
            'title' => $validated['title'],
            'version' => $validated['version'],
            'body_html' => $validated['body_html'],
            'publish_status' => $publishStatus,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        AuditLogger::record('cms_page_updated', $cmsPage, null, ['slug' => $cmsPage->slug, 'version' => $cmsPage->version, 'publish_status' => $publishStatus]);

        return back()->with('success', "CMS page '{$cmsPage->title}' updated with revision archived.");
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:40',
            'display_order' => 'nullable|integer|min:0',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url|max:500',
            'og_title' => 'nullable|string|max:191',
            'og_description' => 'nullable|string|max:320',
        ]);

        $slug = Str::slug($validated['title']);
        $cat = ServiceCategory::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? 'sparkles',
            'display_order' => $validated['display_order'] ?? 0,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'is_active' => true,
            'updated_by' => $request->user()->id,
        ]);

        AuditLogger::record('category_created', $cat);

        return back()->with('success', "Specialty category '{$cat->title}' added.");
    }

    public function updateCategory(Request $request, ServiceCategory $category)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'meta_title' => 'nullable|string|max:191',
            'meta_description' => 'nullable|string|max:320',
            'canonical_url' => 'nullable|url|max:500',
            'og_title' => 'nullable|string|max:191',
            'og_description' => 'nullable|string|max:320',
            'image_alt_text' => 'nullable|string|max:255',
        ]);

        $category->update(array_merge($validated, ['updated_by' => $request->user()->id]));
        AuditLogger::record('category_updated', $category);

        return back()->with('success', "Specialty '{$category->title}' & SEO metadata updated.");
    }

    public function storeTestimonial(Request $request)
    {
        $validated = $request->validate([
            'display_name' => 'required|string|max:120',
            'patient_country' => 'required|string|max:60',
            'service_id' => 'nullable|exists:services,id',
            'rating' => 'required|integer|min:1|max:5',
            'content' => 'required|string|max:1500',
            'source' => 'required|in:verified_visit,google,international',
        ]);

        $canPublish = $request->user()->canAny(['testimonials.moderate', 'content.verify_clinical']);

        Testimonial::create(array_merge($validated, [
            'publish_status' => $canPublish ? 'published' : 'pending',
            'verified_by' => $canPublish ? $request->user()->id : null,
            'verified_at' => $canPublish ? now() : null,
        ]));

        return back()->with('success', $canPublish ? 'Verified testimonial published.' : 'Testimonial submitted for moderation.');
    }

    public function toggleTestimonial(Testimonial $testimonial)
    {
        $next = $testimonial->publish_status === 'published' ? 'pending' : 'published';
        $testimonial->update(['publish_status' => $next]);

        return back()->with('success', "Testimonial status set to {$next}.");
    }

    public function storeFaq(Request $request)
    {
        $validated = $request->validate([
            'scope' => 'required|in:general,service,international,camp',
            'service_id' => 'nullable|exists:services,id',
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:2000',
            'display_order' => 'nullable|integer|min:0',
        ]);

        Faq::create(array_merge($validated, ['is_published' => true, 'display_order' => $validated['display_order'] ?? 0]));

        return back()->with('success', 'FAQ added to knowledge base and JSON-LD schema.');
    }

    public function storeRedirect(Request $request)
    {
        $validated = $request->validate([
            'source_path' => 'required|string|max:255',
            'target_url' => 'required|string|max:500',
            'status_code' => 'required|in:301,302',
            'notes' => 'nullable|string|max:255',
        ]);

        $source = SeoRedirect::normalizePath($validated['source_path']);
        $target = trim($validated['target_url']);

        // Reject open-redirect protocol-relative targets and self-redirect loops
        if (str_starts_with($target, '//') || (! str_starts_with($target, '/') && ! filter_var($target, FILTER_VALIDATE_URL))) {
            return back()->withErrors(['target_url' => 'Target must be a relative path (starting with /) or a valid URL.']);
        }
        if (str_starts_with($target, '/') && SeoRedirect::normalizePath($target) === $source) {
            return back()->withErrors(['target_url' => 'Source and target paths cannot be identical (redirect loop blocked).']);
        }

        $redirect = SeoRedirect::updateOrCreate(
            ['source_path' => $source],
            [
                'target_url' => $target,
                'status_code' => (int) $validated['status_code'],
                'is_active' => true,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]
        );

        AuditLogger::record('seo_redirect_saved', $redirect, null, [
            'source_path' => $source,
            'target_url' => $target,
            'status_code' => $redirect->status_code,
        ]);

        return back()->with('success', "SEO redirect {$source} → {$target} ({$redirect->status_code}) saved.");
    }

    public function destroyRedirect(SeoRedirect $redirect)
    {
        AuditLogger::record('seo_redirect_deleted', $redirect, null, ['source_path' => $redirect->source_path]);
        $redirect->delete();

        return back()->with('success', 'SEO redirect rule removed.');
    }
}
