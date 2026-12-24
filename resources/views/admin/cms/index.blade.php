@extends('layouts.admin')

@section('title', 'CMS Pages, Specialties SEO, Testimonials & FAQs')

@section('content')
<div class="space-y-6">
    <!-- CMS & Legal Pages with Full SEO Controls -->
    <x-ui.card padding="p-6" class="space-y-5">
        <div class="border-b border-[#E6E9E5] pb-3">
            <h1 class="text-lg font-bold text-[#182B28]">Website &amp; Compliance CMS Pages (Versioned + Editable SEO)</h1>
            <p class="text-xs text-[#53615D]">Manage About MAXCARE, Privacy Policy, Terms &amp; Conditions, Medical Disclaimer, and Open Graph / Canonical SEO fields.</p>
        </div>
        <div class="space-y-5">
            @foreach($pages as $page)
            <form action="{{ route('admin.cms.pages.update', $page) }}" method="POST" class="p-5 rounded-2xl bg-[#F7F5F0] border border-[#E6E9E5] space-y-3 text-xs">
                @csrf
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <strong class="text-sm font-mono text-[#063833]">/{{ $page->slug }}</strong>
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="teal">{{ strtoupper($page->page_type) }} &bull; v{{ $page->version }}</x-ui.badge>
                        <x-ui.badge :variant="$page->publish_status === 'published' ? 'success' : 'gold'">{{ strtoupper($page->publish_status) }}</x-ui.badge>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <input type="text" name="title" value="{{ $page->title }}" required class="sm:col-span-2 mc-control text-xs" placeholder="Page Heading">
                    <input type="text" name="version" value="{{ $page->version }}" required placeholder="Version" class="mc-control text-xs">
                    <select name="publish_status" class="mc-control text-xs">
                        <option value="published" {{ $page->publish_status === 'published' ? 'selected' : '' }}>Published</option>
                        <option value="pending_review" {{ $page->publish_status === 'pending_review' ? 'selected' : '' }}>Pending Review</option>
                        <option value="draft" {{ $page->publish_status === 'draft' ? 'selected' : '' }}>Draft</option>
                    </select>
                </div>
                <textarea name="body_html" rows="4" required class="mc-control text-xs font-mono">{{ $page->body_html }}</textarea>

                <details class="bg-white border border-[#E6E9E5] rounded-xl p-3 space-y-2">
                    <summary class="font-bold text-[#063833] cursor-pointer">SEO, Canonical URL &amp; Open Graph Metadata</summary>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-2">
                        <input type="text" name="meta_title" value="{{ $page->meta_title }}" placeholder="SEO Page Title" class="mc-control text-xs">
                        <input type="url" name="canonical_url" value="{{ $page->canonical_url }}" placeholder="Canonical URL (Optional)" class="mc-control text-xs">
                        <input type="text" name="meta_description" value="{{ $page->meta_description }}" placeholder="Meta Description" class="mc-control text-xs">
                        <input type="text" name="og_title" value="{{ $page->og_title }}" placeholder="Open Graph Title" class="mc-control text-xs">
                        <input type="text" name="og_description" value="{{ $page->og_description }}" placeholder="Open Graph Description" class="sm:col-span-2 mc-control text-xs">
                    </div>
                </details>

                <div class="flex flex-col sm:flex-row justify-between items-center gap-3">
                    <input type="text" name="change_notes" placeholder="Revision note (e.g. Updated clinical governance copy)" class="mc-control text-xs flex-1">
                    <x-ui.button type="submit" variant="primary" size="sm" class="shrink-0">Save Revision</x-ui.button>
                </div>
            </form>
            @endforeach
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Specialties & SEO Metadata -->
        <x-ui.card padding="p-6" class="space-y-4 text-xs">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-2">Specialties &amp; SEO Controls</h2>
            <form action="{{ route('admin.cms.categories.store') }}" method="POST" class="space-y-2.5 bg-[#F7F5F0] p-4 rounded-xl border border-[#E6E9E5]">
                @csrf
                <strong class="block text-[#182B28]">Add New Specialty</strong>
                <input type="text" name="title" required placeholder="Specialty Title" class="mc-control text-xs">
                <input type="text" name="description" placeholder="Short description" class="mc-control text-xs">
                <x-ui.button type="submit" variant="primary" size="sm">Add Specialty</x-ui.button>
            </form>
            <div class="space-y-3 pt-1">
                @foreach($categories as $cat)
                <form action="{{ route('admin.cms.categories.update', $cat) }}" method="POST" class="p-3.5 rounded-xl bg-[#F7F5F0] border border-[#E6E9E5] space-y-2">
                    @csrf
                    <div class="flex justify-between items-center">
                        <strong class="text-[#182B28]">{{ $cat->title }}</strong>
                        <span class="font-mono text-[#063833]">/{{ $cat->slug }}</span>
                    </div>
                    <input type="text" name="title" value="{{ $cat->title }}" required class="mc-control text-xs">
                    <input type="text" name="description" value="{{ $cat->description }}" placeholder="Description" class="mc-control text-xs">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="meta_title" value="{{ $cat->meta_title }}" placeholder="SEO Title" class="mc-control text-xs">
                        <input type="url" name="canonical_url" value="{{ $cat->canonical_url }}" placeholder="Canonical URL" class="mc-control text-xs">
                        <input type="text" name="meta_description" value="{{ $cat->meta_description }}" placeholder="Meta Description" class="sm:col-span-2 mc-control text-xs">
                    </div>
                    <x-ui.button type="submit" variant="secondary" size="sm">Update Specialty &amp; SEO</x-ui.button>
                </form>
                @endforeach
            </div>
        </x-ui.card>

        <!-- Testimonials & Treatment/General FAQs -->
        <x-ui.card padding="p-6" class="space-y-4 text-xs">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-2">Add Verified Testimonial</h2>
            <form action="{{ route('admin.cms.testimonials.store') }}" method="POST" class="space-y-2.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <input type="text" name="display_name" required placeholder="Patient Initials / Name" class="mc-control text-xs">
                    <input type="text" name="patient_country" value="Rawalpindi, Pakistan" required class="mc-control text-xs">
                    <select name="source" class="mc-control text-xs">
                        <option value="verified_visit">Verified Visit</option>
                        <option value="international">International</option>
                        <option value="google">Google Review</option>
                    </select>
                </div>
                <select name="service_id" class="mc-control text-xs">
                    <option value="">Link Treatment (Optional)</option>
                    @foreach($services as $srv) <option value="{{ $srv->id }}">{{ $srv->title }}</option> @endforeach
                </select>
                <input type="hidden" name="rating" value="5">
                <textarea name="content" rows="2" required placeholder="Verified patient review text..." class="mc-control text-xs"></textarea>
                <x-ui.button type="submit" variant="primary" size="sm">Publish Testimonial</x-ui.button>
            </form>

            <h2 class="text-base font-bold text-[#182B28] border-t border-[#E6E9E5] pt-4">Add Structured FAQ (General or Per-Treatment)</h2>
            <form action="{{ route('admin.cms.faqs.store') }}" method="POST" class="space-y-2.5">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <select name="scope" class="mc-control text-xs">
                        <option value="general">General Clinic</option>
                        <option value="service">Specific Treatment</option>
                        <option value="international">MAXCARE INTERNATIONAL</option>
                        <option value="camp">Medical Camps</option>
                    </select>
                    <select name="service_id" class="mc-control text-xs">
                        <option value="">Target Treatment (if service FAQ)</option>
                        @foreach($services as $srv) <option value="{{ $srv->id }}">{{ $srv->title }}</option> @endforeach
                    </select>
                </div>
                <input type="text" name="question" required placeholder="Question *" class="mc-control text-xs">
                <textarea name="answer" rows="2" required placeholder="Verified clinical answer *" class="mc-control text-xs"></textarea>
                <x-ui.button type="submit" variant="secondary" size="sm">Add FAQ</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    {{-- SEO Redirect Manager (301 / 302) --}}
    <x-ui.card padding="p-6" class="space-y-4">
        <div class="border-b border-[#E6E9E5] pb-3">
            <h2 class="text-base font-bold text-[#182B28]">SEO URL Redirect Management (301 / 302)</h2>
            <p class="text-xs text-[#53615D]">Preserve search rankings when retiring legacy URLs. Self-loops and open redirects are automatically blocked.</p>
        </div>
        <form action="{{ route('admin.cms.redirects.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
            @csrf
            <div class="md:col-span-4">
                <x-ui.input name="source_path" label="Source Path" placeholder="/old-dental-page" required />
            </div>
            <div class="md:col-span-4">
                <x-ui.input name="target_url" label="Target Path or URL" placeholder="/dental-care" required />
            </div>
            <div class="md:col-span-2">
                <x-ui.select name="status_code" label="HTTP Status" :options="['301' => '301 Permanent', '302' => '302 Temporary']" selected="301" />
            </div>
            <div class="md:col-span-2">
                <x-ui.button type="submit" variant="primary" size="md" class="w-full">Add Redirect</x-ui.button>
            </div>
        </form>

        <div class="divide-y divide-[#E6E9E5] text-xs">
            @forelse($redirects as $rd)
            <div class="py-2.5 flex flex-wrap justify-between items-center gap-3">
                <div class="space-x-2">
                    <x-ui.badge variant="teal">{{ $rd->status_code }}</x-ui.badge>
                    <span class="font-mono font-bold text-[#182B28]">{{ $rd->source_path }}</span>
                    <span class="text-[#53615D]">&rarr;</span>
                    <span class="font-mono text-[#063833]">{{ $rd->target_url }}</span>
                    <span class="text-[11px] text-[#53615D]">({{ number_format($rd->hit_count) }} hits)</span>
                </div>
                <form action="{{ route('admin.cms.redirects.destroy', $rd) }}" method="POST">
                    @csrf @method('DELETE')
                    <x-ui.button type="submit" variant="danger" size="sm">Delete</x-ui.button>
                </form>
            </div>
            @empty
            <p class="text-[#53615D] py-3">No URL redirect rules configured yet.</p>
            @endforelse
        </div>
    </x-ui.card>
</div>
@endsection
